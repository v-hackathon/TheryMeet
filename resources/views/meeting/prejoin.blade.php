<x-app-layout>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <div class="fixed inset-0 z-50 bg-[#0F172A] text-white flex flex-col font-sans overflow-hidden">
        <div class="fixed inset-0 bg-[#0F172A] flex items-center justify-center p-4 md:p-8">
            <div class="bg-[#1E293B]/90 backdrop-blur-xl border border-[#334155] rounded-[24px] shadow-[0_0_40px_rgba(0,0,0,0.5)] p-6 md:p-10 max-w-[1100px] w-full flex gap-10 flex-col lg:flex-row items-center lg:items-stretch">
                <!-- Left: Camera Preview (Primary Focus) -->
                <div class="flex-1 w-full max-w-[700px] flex flex-col gap-5">
                    <div class="relative w-full aspect-video bg-[#0F172A] rounded-[16px] overflow-hidden shadow-2xl border-2 border-[#334155]">
                        <video id="previewVideo" autoplay muted playsinline class="w-full h-full object-cover transform scale-x-[-1]"></video>
                        <div id="camera-off-overlay" class="absolute inset-0 bg-[#0F172A] flex flex-col items-center justify-center hidden z-10">
                            <div class="w-20 h-20 rounded-full bg-gradient-to-tr from-[#2563EB] to-blue-400 flex items-center justify-center text-3xl font-bold text-white shadow-lg mb-4">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <span class="text-[#94A3B8] font-semibold text-sm">Camera is Off</span>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <button onclick="toggleAudio()" id="toggle-audio-btn" class="w-full sm:w-auto flex items-center justify-center gap-3 px-8 py-3.5 rounded-xl bg-[#334155] hover:bg-[#475569] border border-transparent text-white transition-all shadow-md">
                            <i class="fas fa-microphone text-lg w-5" id="audio-icon"></i>
                            <span class="text-sm font-semibold tracking-wide" id="audio-text">Microphone On</span>
                        </button>
                        <button onclick="toggleVideo()" id="toggle-video-btn" class="w-full sm:w-auto flex items-center justify-center gap-3 px-8 py-3.5 rounded-xl bg-[#334155] hover:bg-[#475569] border border-transparent text-white transition-all shadow-md">
                            <i class="fas fa-video text-lg w-5" id="video-icon"></i>
                            <span class="text-sm font-semibold tracking-wide" id="video-text">Camera On</span>
                        </button>
                    </div>
                </div>
                
                <!-- Right: Meeting Info & Join (Compact & Balanced) -->
                <div class="w-full lg:w-[380px] flex flex-col pt-2 pb-2">
                    <div class="mb-8 text-center lg:text-left">
                        <h1 class="text-3xl font-extrabold text-white mb-3 tracking-tight leading-tight">{{ $meeting->title }}</h1>
                        <div class="inline-flex items-center gap-2 bg-[#0F172A] px-4 py-2 rounded-lg border border-[#334155]">
                            <span class="text-xs text-[#94A3B8] uppercase font-bold tracking-wider">Meeting ID</span>
                            <span class="text-base text-white font-mono font-medium">{{ $meeting->meeting_id }}</span>
                        </div>
                    </div>
                    
                    <div class="flex flex-col gap-3 mb-8">
                        <button onclick="copyInviteLink()" class="w-full bg-[#1E293B] hover:bg-[#334155] border border-[#334155] hover:border-[#475569] text-white py-3.5 rounded-xl text-sm font-semibold transition-all flex items-center justify-center gap-3 shadow-sm group">
                            <i class="fas fa-copy text-[#94A3B8] group-hover:text-white transition-colors"></i> Copy Invite Link
                        </button>
                    </div>

                    <div class="mt-auto flex flex-col gap-5">
                        <button onclick="joinMeeting()" class="w-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white h-[60px] rounded-xl font-bold text-[17px] shadow-[0_8px_20px_-6px_rgba(37,99,235,0.6)] hover:shadow-[0_12px_25px_-6px_rgba(37,99,235,0.8)] hover:-translate-y-0.5 transition-all flex items-center justify-center gap-3">
                            Join Meeting <i class="fas fa-arrow-right text-sm"></i>
                        </button>
                        <div class="flex items-center justify-center gap-6">
                            <button onclick="testSpeaker()" class="text-sm text-[#94A3B8] hover:text-white transition-colors flex items-center gap-2">
                                <i class="fas fa-volume-up"></i> Test Speaker
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="top-notification-banner" class="hidden absolute top-4 left-1/2 -translate-x-1/2 bg-[#1E293B] border border-[#334155] text-white px-6 py-2.5 rounded-full text-sm font-medium shadow-[0_0_20px_rgba(37,99,235,0.3)] z-[100] flex items-center gap-2">
        </div>
    </div>

    <script>
        const MEETING_ID = '{{ $meeting->meeting_id }}';
        let localStream = null;
        let isAudioMuted = false;
        let isVideoMuted = false;

        const previewVideo = document.getElementById('previewVideo');
        
        async function initCamera() {
            try {
                localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                previewVideo.srcObject = localStream;
                
                // Initialize session storage with unmuted state
                sessionStorage.setItem('prejoin_audio_muted_' + MEETING_ID, 'false');
                sessionStorage.setItem('prejoin_video_muted_' + MEETING_ID, 'false');
            } catch (err) {
                console.error("Camera access denied or unavailable", err);
                showNotification("⚠️ Camera/Microphone access denied. You will join without media.");
                isAudioMuted = true;
                isVideoMuted = true;
                sessionStorage.setItem('prejoin_audio_muted_' + MEETING_ID, 'true');
                sessionStorage.setItem('prejoin_video_muted_' + MEETING_ID, 'true');
                updateUI();
            }
        }

        function toggleAudio() {
            isAudioMuted = !isAudioMuted;
            if (localStream && localStream.getAudioTracks().length > 0) {
                localStream.getAudioTracks()[0].enabled = !isAudioMuted;
            }
            sessionStorage.setItem('prejoin_audio_muted_' + MEETING_ID, isAudioMuted.toString());
            updateUI();
        }

        function toggleVideo() {
            isVideoMuted = !isVideoMuted;
            if (localStream && localStream.getVideoTracks().length > 0) {
                localStream.getVideoTracks()[0].enabled = !isVideoMuted;
            }
            sessionStorage.setItem('prejoin_video_muted_' + MEETING_ID, isVideoMuted.toString());
            updateUI();
        }

        function updateUI() {
            const audioBtn = document.getElementById('toggle-audio-btn');
            const audioIcon = document.getElementById('audio-icon');
            const audioText = document.getElementById('audio-text');
            
            const videoBtn = document.getElementById('toggle-video-btn');
            const videoIcon = document.getElementById('video-icon');
            const videoText = document.getElementById('video-text');
            const camOverlay = document.getElementById('camera-off-overlay');

            if (isAudioMuted) {
                audioBtn.classList.replace('bg-[#334155]', 'bg-red-500/20');
                audioBtn.classList.replace('hover:bg-[#475569]', 'hover:bg-red-500/30');
                audioBtn.classList.add('border-red-500/50');
                audioBtn.classList.replace('border-transparent', 'border-red-500/50');
                audioIcon.className = 'fas fa-microphone-slash text-red-500 text-lg w-5';
                audioText.innerText = 'Microphone Off';
                audioText.classList.add('text-red-500');
            } else {
                audioBtn.classList.replace('bg-red-500/20', 'bg-[#334155]');
                audioBtn.classList.replace('hover:bg-red-500/30', 'hover:bg-[#475569]');
                audioBtn.classList.replace('border-red-500/50', 'border-transparent');
                audioBtn.classList.remove('border-red-500/50');
                audioIcon.className = 'fas fa-microphone text-lg w-5';
                audioText.innerText = 'Microphone On';
                audioText.classList.remove('text-red-500');
            }

            if (isVideoMuted) {
                videoBtn.classList.replace('bg-[#334155]', 'bg-red-500/20');
                videoBtn.classList.replace('hover:bg-[#475569]', 'hover:bg-red-500/30');
                videoBtn.classList.add('border-red-500/50');
                videoBtn.classList.replace('border-transparent', 'border-red-500/50');
                videoIcon.className = 'fas fa-video-slash text-red-500 text-lg w-5';
                videoText.innerText = 'Camera Off';
                videoText.classList.add('text-red-500');
                camOverlay.classList.remove('hidden');
            } else {
                videoBtn.classList.replace('bg-red-500/20', 'bg-[#334155]');
                videoBtn.classList.replace('hover:bg-red-500/30', 'hover:bg-[#475569]');
                videoBtn.classList.replace('border-red-500/50', 'border-transparent');
                videoBtn.classList.remove('border-red-500/50');
                videoIcon.className = 'fas fa-video text-lg w-5';
                videoText.innerText = 'Camera On';
                videoText.classList.remove('text-red-500');
                camOverlay.classList.add('hidden');
            }
        }

        function showNotification(msg) {
            const banner = document.getElementById('top-notification-banner');
            banner.innerHTML = msg;
            banner.classList.remove('hidden');
            setTimeout(() => { banner.classList.add('hidden'); }, 3000);
        }

        function testSpeaker() {
            const audio = new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg');
            audio.play();
            showNotification('🎧 Testing speaker...');
        }

        function copyInviteLink() {
            navigator.clipboard.writeText(window.location.href);
            showNotification('📋 Invite link copied!');
        }

        function joinMeeting() {
            // Stop local stream to release camera so the next page can use it smoothly
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
            window.location.href = "{{ route('meeting.show', $meeting->meeting_id) }}";
        }

        // On Load
        window.addEventListener('load', () => {
            // Check if already in meeting room to bypass prejoin
            if (sessionStorage.getItem('has_joined_' + MEETING_ID) === 'true') {
                window.location.href = "{{ route('meeting.show', $meeting->meeting_id) }}";
            } else {
                initCamera();
            }
        });
    </script>
</x-app-layout>
