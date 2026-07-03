document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize variables
    const localVideo = document.getElementById('local-video');
    const videoGrid = document.getElementById('video-grid');
    const toggleAudioBtn = document.getElementById('toggle-audio');
    const toggleVideoBtn = document.getElementById('toggle-video');
    const toggleScreenBtn = document.getElementById('toggle-screen');

    let localStream;
    let currentVideoTrack;
    let currentAudioTrack;
    let peers = {}; // { userId: RTCPeerConnection }
    let isAudioMuted = sessionStorage.getItem('prejoin_audio_muted_' + window.MEETING_ID) === 'true';
    let isVideoMuted = sessionStorage.getItem('prejoin_video_muted_' + window.MEETING_ID) === 'true';
    let HOST_MUTED_ALL = false;
    let HOST_STOPPED_CAMS = false;
    let isScreenSharing = false;

    const rtcConfig = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' }
        ]
    };

    async function initMedia() {
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            
            // Apply initial states from Pre-Join Screen
            if (isAudioMuted && localStream.getAudioTracks().length > 0) {
                localStream.getAudioTracks()[0].enabled = false;
            }
            if (isVideoMuted && localStream.getVideoTracks().length > 0) {
                localStream.getVideoTracks()[0].enabled = false;
            }

            localVideo.srcObject = localStream;
            currentVideoTrack = localStream.getVideoTracks()[0];
            currentAudioTrack = localStream.getAudioTracks()[0];
            
            // Sync UI Buttons to match initial state
            if (isAudioMuted) {
                const icon = toggleAudioBtn.querySelector('i');
                const span = toggleAudioBtn.querySelector('.status-text');
                icon.className = 'fas fa-microphone-slash text-red-500 text-lg group-hover:scale-110 transition-transform';
                toggleAudioBtn.querySelector('.rounded-full').classList.replace('bg-[#1E293B]', 'bg-red-500/20');
                toggleAudioBtn.querySelector('.rounded-full').classList.replace('group-hover:bg-[#334155]', 'group-hover:bg-red-500/30');
            }
            if (isVideoMuted) {
                const icon = toggleVideoBtn.querySelector('i');
                const span = toggleVideoBtn.querySelector('.status-text');
                icon.className = 'fas fa-video-slash text-red-500 text-lg group-hover:scale-110 transition-transform';
                toggleVideoBtn.querySelector('.rounded-full').classList.replace('bg-[#1E293B]', 'bg-red-500/20');
                toggleVideoBtn.querySelector('.rounded-full').classList.replace('group-hover:bg-[#334155]', 'group-hover:bg-red-500/30');
                document.getElementById('icon-video-off').classList.remove('hidden');
            }
            
            console.log('Local media initialized');
        } catch (error) {
            console.error('Error accessing media devices:', error);
            localStream = new MediaStream();
            
            // Trick WebRTC into creating video/audio senders even if we have no hardware camera!
            const canvas = document.createElement('canvas');
            canvas.width = 640; canvas.height = 480;
            canvas.getContext('2d').fillRect(0, 0, 640, 480);
            const dummyVideoTrack = canvas.captureStream(1).getVideoTracks()[0];
            dummyVideoTrack.enabled = false;
            localStream.addTrack(dummyVideoTrack);

            // Dummy audio track
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const dst = ctx.createMediaStreamDestination();
            const dummyAudioTrack = dst.stream.getAudioTracks()[0];
            dummyAudioTrack.enabled = false;
            localStream.addTrack(dummyAudioTrack);

            currentVideoTrack = dummyVideoTrack;
            currentAudioTrack = dummyAudioTrack;

            if (window.showNotification) {
                window.showNotification('⚠️ Camera/Microphone in use or denied. Joining without media.');
            } else {
                alert('Camera/Microphone in use or denied. Joining without media.');
            }
        }

        // Apply any restrictions that may have arrived via WebRTC signal while media was initializing
        if (HOST_MUTED_ALL && !window.IS_HOST) {
            if (!isAudioMuted) toggleAudioBtn.click();
        }
        if (HOST_STOPPED_CAMS && !window.IS_HOST) {
            if (!isVideoMuted) toggleVideoBtn.click();
        }
        
        window.connectToSignaling = connectToSignaling;

        // Auto-join signal
        if (window.IS_APPROVED && window.connectToSignaling) {
            window.connectToSignaling();
        }
    }

    function connectToSignaling() {
        if (!window.Echo) {
            console.error('Laravel Echo is not initialized. Ensure app.js is loaded.');
            return;
        }

        const safeMeetingId = window.MEETING_ID.replace(/\s+/g, '-');
        const channel = window.Echo.join(`meeting.${safeMeetingId}`);

        channel.here((users) => {
            console.log('Currently in room:', users);
            users.forEach(user => {
                if (user.id != window.USER_ID) {
                    window.userMap[user.id] = user.name;
                }
                if (user.id != window.USER_ID && window.USER_ID > user.id) {
                    callUser(user.id);
                }
            });
            if (window.updateUINames) window.updateUINames();
        })
        .joining((user) => {
            console.log('User joined:', user.name);
            window.userMap[user.id] = user.name;
            if (window.updateUINames) window.updateUINames();

            // Host sends current restrictions to the new user so they don't bypass them by refreshing
            if (window.IS_HOST) {
                setTimeout(() => {
                    if (window.ALL_MUTED) {
                        sendSignal(user.id, { type: 'action', action: 'mute-all' });
                    }
                    if (window.ALL_CAMS_STOPPED) {
                        sendSignal(user.id, { type: 'action', action: 'stop-cams' });
                    }
                }, 2000); // Small delay to ensure the user is ready to receive
            }

            if (window.USER_ID > user.id) {
                callUser(user.id);
            }
        })
        .leaving((user) => {
            console.log('User left:', user.name);
            delete window.userMap[user.id];
            if (window.updateUINames) window.updateUINames();
            removeVideoElement(user.id);
            if (peers[user.id]) {
                peers[user.id].close();
                delete peers[user.id];
            }
        })
        .listen('.webrtc.signal', (event) => {
            console.log('FULL EVENT', event);
            const payload = event.data;
            const senderId = event.senderId;
            
            if (senderId == window.USER_ID) return;
            if (payload.target_id != window.USER_ID && payload.target_id !== 'all') return;

            let signalData = payload.signal_data;
            if (typeof signalData === 'string') {
                try {
                    signalData = JSON.parse(signalData);
                } catch(e) {}
            }

            // Intercept Waiting Room Approval
            if (signalData && signalData.type === 'approve-join') {
                window.dispatchEvent(new CustomEvent('approved-join'));
                return;
            }

            if (signalData && signalData.type === 'action') {
                handleHostAction(signalData.action, signalData.payload);
                return;
            }

            handleSignal(senderId, signalData);
        })
        .listen('.App\\Events\\ChatMessageSent', (event) => {
            appendMessage(event.sender, event.message);
        });
    }

    function handleHostAction(action, payload = {}) {
        if (action === 'mute-all') {
            HOST_MUTED_ALL = true;
            if (!isAudioMuted) toggleAudioBtn.click();
            if (window.showNotification) window.showNotification('🎤 Host muted everyone');
        } else if (action === 'unmute-all') {
            HOST_MUTED_ALL = false;
            if (isAudioMuted) toggleAudioBtn.click();
            if (window.showNotification) window.showNotification('🎤 Host unmuted everyone');
        } else if (action === 'stop-cams') {
            HOST_STOPPED_CAMS = true;
            if (!isVideoMuted) toggleVideoBtn.click();
            if (window.showNotification) window.showNotification('📷 Host stopped all cameras');
        } else if (action === 'start-cams') {
            HOST_STOPPED_CAMS = false;
            if (isVideoMuted) toggleVideoBtn.click();
            if (window.showNotification) window.showNotification('📷 Host started all cameras');
        } else if (action === 'end-for-all') {
            sessionStorage.removeItem('has_joined_' + window.MEETING_ID);
            window.location.href = '/dashboard';
        } else if (action === 'kick') {
            if (payload.userId == window.USER_ID) {
                sessionStorage.removeItem('has_joined_' + window.MEETING_ID);
                alert('You have been kicked from the meeting.');
                window.location.href = '/dashboard';
            }
        }
    }

    let pendingSignals = [];

    async function callUser(userId) {
        if (!window.IS_APPROVED) return; // WAIT FOR APPROVAL
        
        console.log('Calling user:', userId);
        const peer = createPeerConnection(userId);
        peers[userId] = peer;

        if (currentAudioTrack) peer.addTrack(currentAudioTrack, localStream);
        if (currentVideoTrack) peer.addTrack(currentVideoTrack, localStream);

        const offer = await peer.createOffer();
        await peer.setLocalDescription(offer);
        console.log('Offer Created for user', userId);

        sendSignal(userId, {
            type: peer.localDescription.type,
            sdp: peer.localDescription.sdp
        });
        
        // Immediately send our current media state to the new peer
        sendSignal(userId, { type: 'media-state', audio: !isAudioMuted, video: !isVideoMuted });
    }

    async function handleSignal(userId, data) {
        const parsedData = typeof data === 'string' ? JSON.parse(data) : data;

        if (!window.IS_APPROVED) {
            console.log('Queueing signal from', userId, 'while waiting for approval');
            pendingSignals.push({ userId, parsedData });
            return;
        }

        if (parsedData.type === 'chat') {
            appendMessage(parsedData.sender + " (Direct Message)", parsedData.message, true);
            return;
        }
        
        if (parsedData.type === 'media-state') {
            const micIcon = document.querySelector(`#remote-mic-${userId} i`);
            const micContainer = document.getElementById(`remote-mic-${userId}`);
            const listMicIcon = document.querySelector(`.remote-list-mic-${userId}`);
            
            if (micIcon) {
                if (parsedData.audio) {
                    micIcon.className = 'fas fa-microphone text-[#22C55E] text-xs';
                    if (micContainer) {
                        micContainer.classList.remove('bg-red-500/20', 'border-red-500/50');
                        micContainer.classList.add('bg-[#1E293B]/80', 'border-[#334155]');
                    }
                } else {
                    micIcon.className = 'fas fa-microphone-slash text-red-500 text-xs';
                    if (micContainer) {
                        micContainer.classList.remove('bg-[#1E293B]/80', 'border-[#334155]');
                        micContainer.classList.add('bg-red-500/20', 'border-red-500/50');
                    }
                }
            }
            if (listMicIcon) {
                listMicIcon.className = parsedData.audio ? `fas fa-microphone text-[#22C55E] text-sm remote-list-mic-${userId}` : `fas fa-microphone-slash text-red-500 text-sm remote-list-mic-${userId}`;
            }

            const camIcon = document.querySelector(`#remote-cam-${userId} i`);
            const camContainer = document.getElementById(`remote-cam-${userId}`);
            const listCamIcon = document.querySelector(`.remote-list-cam-${userId}`);
            const participantCard = document.getElementById(`video-container-${userId}`);
            const avatarOverlay = participantCard ? participantCard.querySelector('.video-avatar') : null;
            
            if (camIcon) {
                if (parsedData.video) {
                    camIcon.className = 'fas fa-video text-[#22C55E] text-xs';
                    if (camContainer) {
                        camContainer.classList.remove('bg-red-500/20', 'border-red-500/50');
                        camContainer.classList.add('bg-[#1E293B]/80', 'border-[#334155]');
                    }
                    if (avatarOverlay) avatarOverlay.classList.replace('opacity-100', 'opacity-0');
                } else {
                    camIcon.className = 'fas fa-video-slash text-red-500 text-xs';
                    if (camContainer) {
                        camContainer.classList.remove('bg-[#1E293B]/80', 'border-[#334155]');
                        camContainer.classList.add('bg-red-500/20', 'border-red-500/50');
                    }
                    if (avatarOverlay) avatarOverlay.classList.replace('opacity-0', 'opacity-100');
                }
            }
            if (listCamIcon) {
                listCamIcon.className = parsedData.video ? `fas fa-video text-[#22C55E] text-sm remote-list-cam-${userId}` : `fas fa-video-slash text-red-500 text-sm remote-list-cam-${userId}`;
            }
            return;
        }

        let peer = peers[userId];
        if (!peer) {
            console.log('Creating new peer for incoming signal from', userId);
            peer = createPeerConnection(userId);
            peers[userId] = peer;
            
            if (currentAudioTrack) peer.addTrack(currentAudioTrack, localStream);
            if (currentVideoTrack) peer.addTrack(currentVideoTrack, localStream);
        }

        // Base64 decode the SDP to bypass any PHP/WebSocket corruption
        if (parsedData.sdp) {
            try {
                parsedData.sdp = decodeURIComponent(escape(atob(parsedData.sdp)));
            } catch(e) {
                console.error("Base64 Decode Error:", e);
            }
        }

        try {
            if (parsedData.type === 'offer') {
                console.log('Offer Received from', userId);
                console.log('TYPE', parsedData.type);
                console.log('SDP LENGTH', parsedData.sdp ? parsedData.sdp.length : 0);
                
                await peer.setRemoteDescription(new RTCSessionDescription(parsedData));
                console.log('REMOTE DESCRIPTION SET (Offer)');
                
                const answer = await peer.createAnswer();
                await peer.setLocalDescription(answer);
                console.log('Answer Created for', userId);
                
                sendSignal(userId, {
                    type: peer.localDescription.type,
                    sdp: peer.localDescription.sdp
                });

                // Immediately send our current media state to the caller
                sendSignal(userId, { type: 'media-state', audio: !isAudioMuted, video: !isVideoMuted });

                processIceBuffer(peer);
            } else if (parsedData.type === 'answer') {
                console.log('Answer Received from', userId);
                console.log('TYPE', parsedData.type);
                console.log('SDP LENGTH', parsedData.sdp ? parsedData.sdp.length : 0);
                
                await peer.setRemoteDescription(new RTCSessionDescription(parsedData));
                console.log('REMOTE DESCRIPTION SET (Answer)');

                processIceBuffer(peer);
            } else if (parsedData.type === 'ice-candidate') {
                console.log('ICE Candidate Received from', userId);
                if (peer.remoteDescription) {
                    await peer.addIceCandidate(new RTCIceCandidate(parsedData.candidate));
                } else {
                    if (!peer.iceBuffer) peer.iceBuffer = [];
                    peer.iceBuffer.push(parsedData.candidate);
                }
            }
        } catch (e) {
            console.error('FULL SDP ERROR', e);
            console.log('parsedData causing error:', parsedData);
        }
    }

    function processIceBuffer(peer) {
        if (peer.iceBuffer) {
            peer.iceBuffer.forEach(candidate => peer.addIceCandidate(new RTCIceCandidate(candidate)));
            peer.iceBuffer = [];
        }
    }

    function createPeerConnection(userId) {
        const peer = new RTCPeerConnection(rtcConfig);

        peer.onconnectionstatechange = () => {
            console.log('Connection State:', peer.connectionState);
        };

        peer.oniceconnectionstatechange = () => {
            console.log('ICE State:', peer.iceConnectionState);
        };

        peer.onicecandidate = (event) => {
            if (event.candidate) {
                sendSignal(userId, { type: 'ice-candidate', candidate: event.candidate });
            }
        };

        peer.ontrack = (event) => {
            console.log('Remote stream received from', userId);
            addVideoElement(userId, event.streams[0]);
        };

        return peer;
    }

    function sendSignal(targetUserId, data) {
        // Base64 encode the SDP to completely bypass Laravel string sanitization quirks
        let safeData = { ...data };
        if (safeData.sdp) {
            try {
                safeData.sdp = btoa(unescape(encodeURIComponent(safeData.sdp)));
            } catch(e) {
                console.error("Base64 Encode Error:", e);
            }
        }

        fetch('/webrtc/signal', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.CSRF_TOKEN
            },
            body: JSON.stringify({
                meeting_id: window.MEETING_ID,
                target_id: targetUserId,
                data: safeData
            })
        });
    }
    
    window.sendWebRTCSignal = sendSignal;
    window.callWebRTCUser = callUser;

    function addVideoElement(userId, stream) {
        let container = document.getElementById(`video-container-${userId}`);
        if (!container) {
            container = document.createElement('div');
            container.id = `video-container-${userId}`;
            container.className = 'video-card shadow-md border border-gray-700';
            
            const video = document.createElement('video');
            video.id = `video-${userId}`;
            video.autoplay = true;
            video.playsInline = true;
            video.srcObject = stream;
            
            video.onloadedmetadata = () => {
                video.play().catch(e => console.error('Error playing remote video:', e));
            };

            const label = document.createElement('div');
            label.className = 'absolute bottom-2 left-2 bg-black bg-opacity-60 text-white px-2 py-1 rounded text-sm';
            label.innerText = `User ${userId}`;

            container.appendChild(video);
            container.appendChild(label);
            videoGrid.appendChild(container);
        } else {
            const video = document.getElementById(`video-${userId}`);
            if (video.srcObject !== stream) {
                video.srcObject = stream;
            }
            // Always try to play if it was suspended
            video.play().catch(e => console.warn('Play interrupted:', e));
        }
    }

    function removeVideoElement(userId) {
        const container = document.getElementById(`video-container-${userId}`);
        if (container) {
            container.remove();
        }
    }

    toggleAudioBtn.addEventListener('click', (e) => {
        if (!localStream || localStream.getAudioTracks().length === 0) return;
        
        if (isAudioMuted && HOST_MUTED_ALL && e.isTrusted && !window.IS_HOST) {
            if (window.showNotification) window.showNotification('🛑 The Host has muted all participants.');
            return;
        }

        isAudioMuted = !isAudioMuted;
        localStream.getAudioTracks()[0].enabled = !isAudioMuted;
        document.getElementById('icon-mic-on').classList.toggle('hidden', isAudioMuted);
        document.getElementById('icon-mic-off').classList.toggle('hidden', !isAudioMuted);
        
        const localMicIcon = document.getElementById('local-mic-status-icon');
        if (localMicIcon) {
            localMicIcon.className = isAudioMuted ? 'fas fa-microphone-slash text-[12px] text-red-500' : 'fas fa-microphone text-[12px] text-[#22C55E]';
        }
        
        // Broadcast new state to all peers
        Object.keys(peers).forEach(userId => {
            sendSignal(userId, { type: 'media-state', audio: !isAudioMuted, video: !isVideoMuted });
        });
    });

    toggleVideoBtn.addEventListener('click', (e) => {
        if (!localStream || localStream.getVideoTracks().length === 0) return;

        if (isVideoMuted && HOST_STOPPED_CAMS && e.isTrusted && !window.IS_HOST) {
            if (window.showNotification) window.showNotification('🛑 The Host has disabled cameras.');
            return;
        }

        isVideoMuted = !isVideoMuted;
        localStream.getVideoTracks()[0].enabled = !isVideoMuted;
        document.getElementById('icon-video-on').classList.toggle('hidden', isVideoMuted);
        document.getElementById('icon-video-off').classList.toggle('hidden', !isVideoMuted);
        
        const localCamIcon = document.getElementById('local-cam-status-icon');
        if (localCamIcon) {
            localCamIcon.className = isVideoMuted ? 'fas fa-video-slash text-[12px] text-red-500' : 'fas fa-video text-[12px] text-[#22C55E]';
        }
        
        const localAvatar = document.getElementById('local-avatar-overlay');
        if (localAvatar) {
            localAvatar.style.display = isVideoMuted ? 'flex' : 'none';
        }

        // Broadcast new state to all peers
        Object.keys(peers).forEach(userId => {
            sendSignal(userId, { type: 'media-state', audio: !isAudioMuted, video: !isVideoMuted });
        });
    });

    // Screen Share Implementation
    toggleScreenBtn.addEventListener('click', async () => {
        if (!isScreenSharing) {
            try {
                const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true });
                const screenTrack = screenStream.getVideoTracks()[0];

                currentVideoTrack = screenTrack;
                localVideo.srcObject = screenStream;
                localVideo.play().catch(e => console.error('Error playing screen share:', e));

                Object.values(peers).forEach(peer => {
                    const sender = peer.getSenders().find(s => s.track && s.track.kind === 'video');
                    if (sender) sender.replaceTrack(screenTrack);
                });

                screenTrack.onended = () => {
                    stopScreenShare();
                };

                isScreenSharing = true;
                toggleScreenBtn.classList.add('bg-blue-600');
                toggleScreenBtn.classList.remove('bg-gray-600');
            } catch (err) {
                console.error('Error sharing screen:', err);
            }
        } else {
            stopScreenShare();
        }
    });

    function stopScreenShare() {
        if (!localStream || localStream.getVideoTracks().length === 0) {
            isScreenSharing = false;
            toggleScreenBtn.classList.remove('bg-blue-600');
            toggleScreenBtn.classList.add('bg-gray-600');
            return;
        }

        currentVideoTrack = localStream.getVideoTracks()[0];
        localVideo.srcObject = localStream;
        localVideo.play().catch(e => console.error('Error playing local video:', e));
        
        Object.values(peers).forEach(peer => {
            const sender = peer.getSenders().find(s => s.track && s.track.kind === 'video');
            if (sender && currentVideoTrack) sender.replaceTrack(currentVideoTrack);
        });
        isScreenSharing = false;
        toggleScreenBtn.classList.remove('bg-blue-600');
        toggleScreenBtn.classList.add('bg-gray-600');
    }

    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const chatMessages = document.getElementById('chat-messages');
    const chatRecipient = document.getElementById('chat-recipient');

    chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const message = chatInput.value.trim();
        if (!message) return;

        chatInput.value = '';
        
        const recipientId = chatRecipient ? chatRecipient.value : 'all';

        if (recipientId === 'all') {
            // Send to Everyone via standard broadcast
            fetch('/webrtc/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.CSRF_TOKEN,
                },
                body: JSON.stringify({
                    meeting_id: window.MEETING_ID,
                    message: message
                })
            });
        } else {
            // Send Direct Message via Signal
            sendSignal(recipientId, {
                type: 'chat',
                sender: window.USER_NAME,
                message: message
            });
            // Show it locally
            const recipientName = window.userMap[recipientId] || 'User';
            appendMessage(`You (to ${recipientName})`, message, true);
        }
    });

    window.appendMessage = function(sender, message, isPrivate = false) {
        const div = document.createElement('div');
        if (isPrivate) {
            div.className = 'bg-purple-900/40 p-2.5 rounded-lg shadow-sm text-sm border border-purple-500/30';
            div.innerHTML = `<div class="text-[10px] font-bold text-purple-400 mb-0.5">${sender}</div> <div class="text-purple-100 leading-snug">${message}</div>`;
        } else {
            div.className = 'bg-[#0F172A] p-2.5 rounded-lg shadow-sm text-sm border border-[#334155]';
            div.innerHTML = `<div class="text-[10px] font-bold text-[#2563EB] mb-0.5">${sender}</div> <div class="text-white leading-snug">${message}</div>`;
        }
        chatMessages.appendChild(div);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    };
    
    // Override local appendMessage so webrtc.chat channel listener uses the new styled one
    function appendMessage(sender, message, isPrivate = false) {
        window.appendMessage(sender, message, isPrivate);
    }

    initMedia();
});
