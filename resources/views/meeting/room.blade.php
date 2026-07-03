<x-app-layout>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px) translateX(-50%); }
            to { opacity: 1; transform: translateY(0) translateX(-50%); }
        }
        .chat-bubble-enter {
            animation: slideUp 0.3s ease-out forwards;
        }
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .speaking {
            box-shadow: 0 0 0 2px #22c55e, 0 0 20px rgba(34,197,94,.4) !important;
            border-color: #22C55E !important;
        }
        .dropdown-menu {
            display: none;
        }
        .group:hover .dropdown-menu, .dropdown-menu:hover {
            display: block;
        }
        .icon-size {
            font-size: 22px;
        }
        .hidden {
            display: none !important;
        }
    </style>

    <div x-data="{
            chatOpen: true,
            activeTab: 'participants',
            participantsCount: 1,
            requestsCount: 0,
            requestsArray: [],
            isRecording: false,
            init() {
                this.requestsArray = Object.values(window.waitingUsersMap || {});
                this.requestsCount = this.requestsArray.length;

                window.addEventListener('participants-updated', () => {
                    this.participantsCount = 1 + Object.keys(window.userMap || {}).length;
                });
                window.addEventListener('recording-toggled', (e) => {
                    this.isRecording = e.detail;
                });
                window.addEventListener('requests-updated', () => {
                    this.requestsArray = Object.values(window.waitingUsersMap || {});
                    this.requestsCount = this.requestsArray.length;
                });
            }
        }" 
        class="fixed inset-0 z-50 bg-[#0F172A] text-white flex flex-col font-sans overflow-hidden">
        
        <!-- Pre-Join Screen Removed and moved to prejoin.blade.php -->
        
        <!-- Pre-Join Waiting Room Overlay for Participants -->
        <div id="participant-waiting-overlay" class="fixed inset-0 bg-[#0F172A] z-[200] flex flex-col items-center justify-center transition-opacity duration-500 hidden">
            <div class="flex flex-col items-center gap-6">
                <i class="fas fa-spinner fa-spin text-4xl text-[#2563EB]"></i>
                <h2 class="text-xl font-bold text-white">Waiting for host approval...</h2>
                <p class="text-[#94A3B8] text-sm">The host will let you in soon.</p>
            </div>
        </div>

        <!-- Top Notification Banner -->
        <div id="top-notification-banner" class="hidden absolute top-4 left-1/2 -translate-x-1/2 bg-[#1E293B] border border-[#334155] text-white px-6 py-2.5 rounded-full text-sm font-medium shadow-[0_0_20px_rgba(37,99,235,0.3)] z-[100] flex items-center gap-2">
        </div>

        <!-- Waiting Room Notification Simulation (For Host/Co-Host) -->
        <div id="waiting-room-banner" class="hidden absolute top-20 right-6 bg-[#1E293B] border border-[#334155] text-white px-5 py-4 rounded-xl shadow-[0_0_20px_rgba(0,0,0,0.5)] z-[100] flex-col gap-3 min-w-[280px] animate-[slideUp_0.3s_ease-out_forwards]">
            <p class="font-semibold text-sm">👤 <span id="waiting-user-name">Guest</span> wants to join</p>
            <div class="flex gap-2">
                <button onclick="window.acceptWaitingUser()" class="flex-1 bg-[#22C55E] hover:bg-green-600 text-white py-1.5 rounded-md text-xs font-bold transition">Accept</button>
                <button onclick="document.getElementById('waiting-room-banner').classList.add('hidden')" class="flex-1 bg-[#EF4444] hover:bg-red-600 text-white py-1.5 rounded-md text-xs font-bold transition">Reject</button>
            </div>
        </div>

        <!-- Raise Hand Notification Simulation -->
        <div id="raise-hand-banner" class="hidden absolute top-[160px] right-6 bg-[#1E293B] border border-[#334155] text-white px-5 py-4 rounded-xl shadow-[0_0_20px_rgba(234,179,8,0.3)] z-[100] flex-col gap-3 min-w-[280px] animate-[slideUp_0.3s_ease-out_forwards]">
            <p class="font-semibold text-sm text-yellow-400">✋ <span id="raise-hand-user-name">User</span> raised hand</p>
            <div class="flex gap-2">
                <button onclick="document.getElementById('raise-hand-banner').classList.add('hidden');" class="flex-1 bg-[#334155] hover:bg-[#475569] text-white py-1.5 rounded-md text-xs font-bold transition">Accept</button>
                <button onclick="document.getElementById('raise-hand-banner').classList.add('hidden');" class="flex-1 bg-[#1E293B] border border-[#475569] hover:bg-[#334155] text-white py-1.5 rounded-md text-xs font-bold transition">Dismiss</button>
            </div>
        </div>

        <!-- Top Header -->
        <header class="h-[60px] bg-[#1E293B] border-b border-[#334155] flex items-center justify-between px-6 shrink-0 z-50 shadow-sm relative">
            <div class="flex items-center gap-4">
                <div class="w-8 h-8 bg-gradient-to-tr from-[#2563EB] to-blue-400 rounded-lg flex items-center justify-center shadow-lg shadow-blue-500/20 text-white font-bold text-xl">
                    T
                </div>
                <div>
                    <h1 class="font-bold text-[15px] leading-tight text-white tracking-wider uppercase">THERYNOX MEET</h1>
                    <p class="text-xs text-[#94A3B8] font-mono mt-0.5">Meeting: {{ $meeting->title }} | ID: {{ $meeting->meeting_id }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <!-- Recording Indicator -->
                <div x-show="isRecording" style="display: none;" class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-500/20 border border-red-500/50 text-xs font-medium text-red-400 shadow-inner mr-2 animate-pulse">
                    🔴 Recording
                </div>

                <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#334155]/30 border border-[#334155] text-xs font-medium text-white shadow-inner">
                    <span class="w-2 h-2 rounded-full bg-[#22C55E] shadow-[0_0_8px_rgba(34,197,94,0.8)] animate-pulse"></span>
                    Excellent
                </div>
                
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#334155]/50 border border-[#334155] cursor-pointer hover:bg-[#334155]/70 transition" @click="chatOpen = true; activeTab = 'participants'">
                    <i class="fas fa-users text-[#94A3B8] text-sm"></i>
                    <span class="text-xs font-semibold text-white" x-text="participantsCount"></span>
                </div>

                <button x-show="window.IS_HOST && requestsCount > 0" style="display: none;" @click="chatOpen = true; activeTab = 'requests'" class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-500/20 border border-red-500/50 text-white cursor-pointer hover:bg-red-500/40 transition animate-bounce focus:outline-none">
                    <i class="fas fa-bell text-red-400 text-sm"></i>
                    <span class="text-xs font-bold text-red-400" x-text="requestsCount"></span>
                </button>

                <button class="text-[#94A3B8] hover:text-white transition focus:outline-none hidden md:block" onclick="if (!document.fullscreenElement) document.documentElement.requestFullscreen(); else document.exitFullscreen();">
                    <i class="fas fa-expand text-lg"></i>
                </button>
            </div>
        </header>

        <!-- Main Workspace -->
        <div class="flex-1 flex overflow-hidden relative bg-[#0F172A] w-full">
            
            <!-- Video Area Container -->
            <div class="flex-1 relative flex flex-col p-4 md:p-6 transition-all duration-300 h-full w-full">
                
                <!-- Participant Thumbnails Row (Top) -->
                <div id="top-strip" class="w-full flex gap-4 overflow-x-auto pb-4 scrollbar-hide z-20 min-h-[140px] items-center justify-center">
                    <!-- Floating Self View (Now in Top Strip) -->
                    <div id="video-container-local" class="participant-card relative w-[220px] h-[120px] rounded-[16px] shrink-0 border-2 border-[#334155] bg-[#1E293B] overflow-visible group hover:border-[#2563EB] transition-all duration-300 shadow-lg cursor-pointer pointer-events-auto flex flex-col" onclick="
                        const activeContainer = document.getElementById('active-speaker-container');
                        const currentActive = activeContainer.firstElementChild;
                        if(currentActive && currentActive.id === 'video-container-local') return;
                        
                        const waitMsg = document.getElementById('waiting-message');
                        if(waitMsg) waitMsg.style.display = 'none';

                        if (currentActive && currentActive.id !== 'waiting-message') {
                            currentActive.className = 'participant-card relative w-[220px] h-[120px] rounded-[16px] shrink-0 border-2 border-[#334155] bg-[#1E293B] overflow-visible group hover:border-[#2563EB] transition-all duration-300 shadow-lg cursor-pointer pointer-events-auto flex flex-col';
                            document.getElementById('top-strip').appendChild(currentActive);
                        }
                        const selfNode = document.getElementById('video-container-local');
                        selfNode.className = 'participant-card relative w-full h-full rounded-[16px] overflow-hidden border-2 border-[#334155] bg-[#1E293B] shadow-2xl transition-all duration-300 pointer-events-auto flex flex-col';
                        activeContainer.appendChild(selfNode);
                    ">
                        
                        <div class="flex-1 relative overflow-hidden rounded-t-[16px] bg-black">
                            <!-- Avatar Overlay -->
                            <div id="local-avatar-overlay" class="absolute inset-0 flex items-center justify-center bg-[#1E293B] z-10 transition-opacity duration-300" style="display: none;">
                                <div class="w-16 h-16 md:w-20 md:h-20 rounded-full bg-gradient-to-tr from-[#2563EB] to-blue-400 flex items-center justify-center text-2xl md:text-3xl font-bold text-white shadow-lg avatar-text">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>
                            </div>

                            <video id="local-video" autoplay muted playsinline class="w-full h-full object-cover transform scale-x-[-1] relative z-20 transition-opacity duration-300"></video>
                            
                            <!-- Status Badge Overlay -->
                            <div class="absolute top-2 left-2 bg-black/60 backdrop-blur-md text-white px-2 py-1 rounded text-[10px] font-bold tracking-wider z-30 flex items-center gap-1">
                                <span class="local-status-text">🟡 Away</span>
                            </div>
                        </div>
                        
                        <!-- Bottom Info Bar -->
                        <div class="h-[32px] bg-[#0F172A] border-t border-[#334155] rounded-b-[16px] flex items-center justify-between px-3 shrink-0">
                            <span class="user-name-label text-xs font-semibold text-white">You</span>
                            <div class="flex items-center gap-2">
                                <i id="local-mic-status-icon" class="fas fa-microphone text-[12px] text-[#22C55E]"></i>
                                <i id="local-cam-status-icon" class="fas fa-video text-[12px] text-[#22C55E]"></i>
                            </div>
                        </div>
                    </div>
                    <!-- Javascript will append remote videos here -->
                </div>

                <!-- Active Speaker View (Center) -->
                <div class="flex-1 w-full flex items-center justify-center relative z-10 min-h-0 pb-[100px]">
                    <div id="active-speaker-container" class="w-full h-full max-w-[1200px] max-h-[70vh] flex items-center justify-center">
                        <div id="waiting-message" class="text-[#94A3B8] flex flex-col items-center gap-4 animate-pulse">
                            <i class="fas fa-video-slash text-5xl opacity-50"></i>
                            <p>Waiting for others to join...</p>
                        </div>
                    </div>
                </div>

                <!-- Hidden video-grid for webrtc.js -->
                <div id="video-grid" class="hidden"></div>

                <!-- Bottom Toolbar (With Labels Below Icons) -->
                <div class="absolute bottom-6 left-1/2 -translate-x-1/2 h-[84px] bg-[#0F172A]/95 backdrop-blur-[15px] border border-[#334155] rounded-[24px] shadow-2xl flex items-center justify-center gap-3 px-6 md:px-10 z-40 w-max max-w-[95%] overflow-x-auto scrollbar-hide">
                    
                    <button id="toggle-audio" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i id="icon-mic-on" class="fas fa-microphone icon-size group-hover:scale-110 transition-transform"></i>
                            <i id="icon-mic-off" class="fas fa-microphone-slash icon-size hidden text-[#EF4444] group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Mute</span>
                    </button>
                    
                    <button id="toggle-video" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i id="icon-video-on" class="fas fa-video icon-size group-hover:scale-110 transition-transform"></i>
                            <i id="icon-video-off" class="fas fa-video-slash icon-size hidden text-[#EF4444] group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Camera</span>
                    </button>
                    
                    <button id="toggle-screen" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-[#22C55E] flex items-center justify-center transition-all duration-300 shadow-md">
                            <i class="fas fa-desktop icon-size group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Share</span>
                    </button>

                    <button id="toggle-record" x-show="window.IS_HOST" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i id="icon-record" class="fas fa-record-vinyl icon-size group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors" id="label-record">Record</span>
                    </button>
                    
                    <div class="w-px h-10 bg-[#334155] mx-1 shrink-0"></div>
                    
                    <button @click="chatOpen = true; activeTab = 'participants'" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i class="fas fa-users icon-size group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Participants</span>
                    </button>
                    
                    <button @click="chatOpen = true; activeTab = 'chat'" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none relative">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i class="fas fa-comments icon-size group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Chat</span>
                    </button>

                    <button onclick="window.raiseHand()" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i class="fas fa-hand text-yellow-400 icon-size group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Raise Hand</span>
                    </button>

                    <button class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none">
                        <div class="w-12 h-12 rounded-full bg-[#1E293B] group-hover:bg-[#334155] text-white flex items-center justify-center transition-all duration-300 shadow-md">
                            <i class="fas fa-cog icon-size group-hover:rotate-45 transition-transform duration-300"></i>
                        </div>
                        <span class="text-[10px] font-semibold text-[#94A3B8] group-hover:text-white transition-colors">Settings</span>
                    </button>
                    
                    <a href="{{ route('dashboard') }}" id="leave-meeting" onclick="sessionStorage.removeItem('has_joined_' + window.MEETING_ID);" class="group flex flex-col items-center justify-center w-[60px] gap-1 focus:outline-none ml-2">
                        <div class="w-12 h-12 rounded-full bg-[#EF4444] hover:bg-red-600 text-white flex items-center justify-center transition-all duration-300 shadow-[0_0_15px_rgba(239,68,68,0.4)]">
                            <i class="fas fa-phone-slash text-[18px] group-hover:scale-110 transition-transform"></i>
                        </div>
                        <span class="text-[10px] font-bold text-[#EF4444] group-hover:text-red-400 transition-colors">Leave</span>
                    </a>
                </div>
            </div>

            <!-- Sidebar Area -->
            <div x-show="chatOpen" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="translate-x-full opacity-0"
                 x-transition:enter-end="translate-x-0 opacity-100"
                 x-transition:leave="transition ease-in duration-300"
                 x-transition:leave-start="translate-x-0 opacity-100"
                 x-transition:leave-end="translate-x-full opacity-0"
                 class="w-full md:w-[380px] bg-[#111827] border-l border-[#334155] flex flex-col shrink-0 absolute md:relative right-0 h-full z-50 shadow-2xl">
                
                <div class="h-[60px] flex items-center px-2 border-b border-[#334155] bg-[#1E293B] shrink-0">
                    <div class="flex p-1 bg-[#0F172A] rounded-lg w-full overflow-x-auto scrollbar-hide">
                        <button @click="activeTab = 'chat'" :class="{'bg-[#334155] text-white shadow': activeTab === 'chat', 'text-[#94A3B8] hover:text-white': activeTab !== 'chat'}" class="flex-1 py-1.5 px-2 text-xs font-semibold rounded-md transition-all whitespace-nowrap">Chat</button>
                        <button @click="activeTab = 'participants'" :class="{'bg-[#334155] text-white shadow': activeTab === 'participants', 'text-[#94A3B8] hover:text-white': activeTab !== 'participants'}" class="flex-1 py-1.5 px-2 text-xs font-semibold rounded-md transition-all flex items-center justify-center gap-1.5 whitespace-nowrap">
                            Participants <span class="bg-[#2563EB] text-white px-1.5 rounded-full text-[10px]" x-text="participantsCount"></span>
                        </button>
                        <button x-show="window.IS_HOST" @click="activeTab = 'requests'" :class="{'bg-[#334155] text-white shadow': activeTab === 'requests', 'text-[#94A3B8] hover:text-white': activeTab !== 'requests'}" class="flex-1 py-1.5 px-2 text-xs font-semibold rounded-md transition-all flex items-center justify-center gap-1.5 whitespace-nowrap">
                            Requests <span class="bg-[#EF4444] text-white px-1.5 rounded-full text-[10px]" x-show="requestsCount > 0" x-text="requestsCount"></span>
                        </button>
                    </div>
                    <button @click="chatOpen = false" class="ml-2 p-1.5 text-[#94A3B8] hover:text-white hover:bg-[#334155] rounded-md transition focus:outline-none">
                        <i class="fas fa-times text-[16px]"></i>
                    </button>
                </div>

                <!-- Chat Content -->
                <div x-show="activeTab === 'chat'" class="flex-1 flex flex-col overflow-hidden relative">
                    <div id="chat-messages" class="flex-1 p-4 overflow-y-auto flex flex-col gap-4 scrollbar-thin scrollbar-thumb-[#334155]">
                        <div class="text-center text-xs text-[#94A3B8] my-2 bg-[#1E293B] py-1 px-3 rounded-full self-center border border-[#334155]">Meeting started securely</div>
                    </div>
                    <div class="p-3 bg-[#1E293B] border-t border-[#334155] shrink-0 z-10 flex flex-col gap-2">
                        <div class="flex items-center text-xs text-[#94A3B8] px-2">
                            <span class="mr-2 font-semibold">To:</span>
                            <select id="chat-recipient" class="bg-[#0F172A] border border-[#334155] rounded px-2 py-1 focus:outline-none text-white appearance-none cursor-pointer hover:bg-[#334155] outline-none max-w-[200px] truncate">
                                <option value="all">Everyone</option>
                            </select>
                            <i class="fas fa-chevron-down ml-[-15px] pointer-events-none text-[10px] text-white"></i>
                        </div>
                        <form id="chat-form" class="relative flex items-center">
                            <input type="text" id="chat-input" class="w-full bg-[#0F172A] border border-[#334155] rounded-full pl-4 pr-12 py-2.5 text-sm text-white placeholder-[#94A3B8] focus:outline-none focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB] transition-all" placeholder="Type a message..." autocomplete="off">
                            <button type="submit" class="absolute right-1.5 w-8 h-8 flex items-center justify-center bg-[#2563EB] hover:bg-blue-500 rounded-full text-white transition-all focus:outline-none">
                                <i class="fas fa-paper-plane text-xs translate-x-[-1px]"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Participants Content (Host controls) -->
                <div x-show="activeTab === 'participants'" class="flex-1 flex flex-col overflow-hidden p-4">
                    <div id="participants-list-container" class="flex flex-col gap-2 overflow-y-auto scrollbar-thin scrollbar-thumb-[#334155] pr-2 pb-4">
                        <!-- Populated by JS -->
                    </div>

                    <!-- Host Management Panel -->
                    <div class="mt-auto pt-4 border-t border-[#334155]" x-show="window.IS_HOST || window.IS_COHOST">
                        <h4 class="text-xs font-bold text-[#94A3B8] uppercase tracking-wider mb-3">Meeting Controls</h4>
                        <div class="grid grid-cols-2 gap-2">
                            <button x-show="window.IS_HOST" onclick="window.toggleLock()" class="bg-[#1E293B] hover:bg-[#334155] border border-[#334155] text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition">
                                <i class="fas fa-lock" id="lock-icon"></i> <span id="lock-text">Lock</span>
                            </button>
                            <button onclick="window.admitAll()" class="bg-[#1E293B] hover:bg-[#334155] border border-[#334155] text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition"><i class="fas fa-user-check"></i> Admit All</button>
                            <button onclick="window.toggleMuteAll()" class="bg-[#1E293B] hover:bg-[#334155] border border-[#334155] text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition"><i id="mute-all-icon" class="fas fa-microphone-slash"></i> <span id="mute-all-text">Mute All</span></button>
                            <button onclick="window.toggleStopCamsAll()" class="bg-[#1E293B] hover:bg-[#334155] border border-[#334155] text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition"><i id="stop-cams-icon" class="fas fa-video-slash"></i> <span id="stop-cams-text">Stop Cams</span></button>
                        </div>
                        <div class="flex gap-2 mt-2">
                            <button onclick="copyInviteLink()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition font-bold"><i class="fas fa-link"></i> Copy Invite</button>
                            <a x-show="window.IS_HOST" href="#" onclick="window.sendHostAction('end-for-all'); sessionStorage.removeItem('has_joined_' + window.MEETING_ID); window.location.href='{{ route('dashboard') }}';" class="flex-1 bg-red-600 hover:bg-red-700 text-white text-xs py-2 rounded-lg flex items-center justify-center gap-2 transition font-bold"><i class="fas fa-power-off"></i> End For All</a>
                        </div>
                    </div>
                </div>

                <!-- Requests Content -->
                <div x-show="activeTab === 'requests'" class="flex-1 flex flex-col overflow-hidden p-4">
                    <div class="flex flex-col gap-3 overflow-y-auto scrollbar-thin scrollbar-thumb-[#334155] pr-2 pb-4">
                        <template x-if="requestsCount === 0">
                            <div class="flex flex-col items-center justify-center text-center mt-10">
                                <i class="fas fa-check-circle text-4xl text-[#334155] mb-3"></i>
                                <p class="text-sm text-[#94A3B8]">No pending requests</p>
                            </div>
                        </template>
                        
                        <template x-for="req in requestsArray" :key="req.userId">
                            <div class="bg-[#1E293B] border border-[#334155] p-3 rounded-xl flex flex-col gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-[#2563EB] flex items-center justify-center text-white font-bold text-xs" x-text="req.name.charAt(0)"></div>
                                    <p class="text-sm font-semibold text-white truncate" x-text="req.name"></p>
                                </div>
                                <div class="flex gap-2">
                                    <button @click="window.acceptWaitingUserSpecific(req.userId)" class="flex-1 bg-[#22C55E] hover:bg-green-600 text-white py-1.5 rounded-md text-xs font-bold transition">Accept</button>
                                    <button @click="window.rejectWaitingUserSpecific(req.userId)" class="flex-1 bg-[#EF4444] hover:bg-red-600 text-white py-1.5 rounded-md text-xs font-bold transition">Reject</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inject Variables -->
    <script>
        window.MEETING_ID = '{{ $meeting->meeting_id }}';
        window.USER_ID = {{ auth()->id() }};
        window.USER_NAME = '{{ auth()->user()->name }}';
        window.CSRF_TOKEN = '{{ csrf_token() }}';
        window.userMap = {};
        window.waitingUsersMap = @json((object)$pendingRequests);
        
        window.IS_HOST = {{ ($meeting->host_id ?? 0) == auth()->id() ? 'true' : 'false' }}; 
        window.IS_APPROVED = {{ $isApproved ? 'true' : 'false' }};
        window.IS_COHOST = false;

        // Remove Pre-Join preview sync

        function copyInviteLink() {
            navigator.clipboard.writeText(window.location.href);
            window.showNotification('📋 Invite link copied!');
        }
        async function shareMeeting() {
            if (navigator.share) {
                await navigator.share({
                    title: 'THERYNOX Meet',
                    url: window.location.href
                });
            } else {
                copyInviteLink();
            }
        }
        
        // Setup Participant Role
        window.USER_ROLE = window.IS_HOST ? 'HOST' : 'PARTICIPANT';

        // Check if bypassed prejoin
        if (sessionStorage.getItem('prejoin_audio_muted_' + window.MEETING_ID) === null) {
            window.location.href = "{{ route('meeting.prejoin', $meeting->meeting_id) }}";
        } else {
            window.JOINED_MEETING = true;
            sessionStorage.setItem('has_joined_' + window.MEETING_ID, 'true');
            if (window.IS_APPROVED && window.connectToSignaling) {
                // Connection handled by webrtc.js init
            } else if (!window.IS_APPROVED) {
                fetch('{{ route("meeting.requestJoin") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                    body: JSON.stringify({ meeting_id: window.MEETING_ID })
                });
            }
        }
        
        // Track Participant Statuses locally
        window.userStatus = {}; // userId -> status (speaking, muted, away)
    </script>

    <!-- UI Interaction Scripts -->
    <script>
        // Notification system
        window.showNotification = (msg) => {
            const banner = document.getElementById('top-notification-banner');
            if (banner) {
                banner.innerHTML = msg;
                banner.classList.remove('hidden');
                banner.style.animation = 'slideDown 0.3s ease-out forwards';
                setTimeout(() => {
                    banner.style.animation = 'none';
                    banner.classList.add('hidden');
                }, 4000);
            }
        };

        // Handle Hand Raise
        window.raiseHand = () => {
            fetch('/webrtc/chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ meeting_id: window.MEETING_ID, message: '✋ RAISED_HAND' })
            });
            window.showNotification('✋ You raised your hand');
        };

        // Handle Recording
        let mediaRecorder;
        let recordedChunks = [];
        document.getElementById('toggle-record')?.addEventListener('click', async () => {
            const recordIcon = document.getElementById('icon-record');
            const isRecordingNow = recordIcon.classList.contains('text-red-500');
            
            if(isRecordingNow) {
                // STOP RECORDING
                if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
                recordIcon.classList.replace('text-red-500', 'text-white');
                document.getElementById('label-record').innerText = "Record";
                window.dispatchEvent(new CustomEvent('recording-toggled', { detail: false }));
                window.showNotification('⏹ Recording Stopped & Saved!');
            } else {
                // START RECORDING
                try {
                    const displayStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
                    try {
                        const localMic = await navigator.mediaDevices.getUserMedia({ audio: true });
                        localMic.getAudioTracks().forEach(track => displayStream.addTrack(track));
                    } catch(e) {}

                    mediaRecorder = new MediaRecorder(displayStream);
                    recordedChunks = [];
                    mediaRecorder.ondataavailable = e => { if (e.data.size > 0) recordedChunks.push(e.data); };
                    mediaRecorder.onstop = () => {
                        const blob = new Blob(recordedChunks, { type: 'video/webm' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        document.body.appendChild(a);
                        a.style = 'display: none';
                        a.href = url;
                        a.download = `THERYNOX_MEET_${new Date().getTime()}.webm`;
                        a.click();
                        window.URL.revokeObjectURL(url);
                        if (recordIcon.classList.contains('text-red-500')) document.getElementById('toggle-record').click();
                    };
                    mediaRecorder.start();

                    recordIcon.classList.replace('text-white', 'text-red-500');
                    document.getElementById('label-record').innerText = "Stop Record";
                    window.dispatchEvent(new CustomEvent('recording-toggled', { detail: true }));
                    window.showNotification('🔴 Recording Started');
                } catch(err) {
                    window.showNotification('❌ Recording failed or cancelled');
                }
            }
        });

        // Real Waiting Room Logic
        window.IS_APPROVED = {{ $isApproved ? 'true' : 'false' }};
        window.approvedUsers = new Set();
        window.waitingUsersMap = @json($pendingRequests);
        
        window.acceptWaitingUser = () => {
            document.getElementById('waiting-room-banner').classList.add('hidden');
            if(window.currentWaitingUserId) {
                window.acceptWaitingUserSpecific(window.currentWaitingUserId);
            }
        };

        window.acceptWaitingUserSpecific = (userId) => {
            fetch('{{ route("meeting.approveJoin") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.CSRF_TOKEN },
                body: JSON.stringify({ meeting_id: window.MEETING_ID, user_id: userId })
            }).then(() => {
                window.approvedUsers.add(userId);
                const name = window.waitingUsersMap[userId] ? window.waitingUsersMap[userId].name : 'User';
                window.showNotification(`✅ Admitted ${name}`);
                delete window.waitingUsersMap[userId];
                window.dispatchEvent(new CustomEvent('requests-updated'));
            });
        };

        window.rejectWaitingUserSpecific = (userId) => {
            delete window.waitingUsersMap[userId];
            window.dispatchEvent(new CustomEvent('requests-updated'));
        };

        window.MEETING_LOCKED = false;
        window.toggleLock = () => {
            window.MEETING_LOCKED = !window.MEETING_LOCKED;
            const icon = document.getElementById('lock-icon');
            const text = document.getElementById('lock-text');
            if (window.MEETING_LOCKED) {
                icon.className = 'fas fa-lock text-red-500';
                text.innerText = 'Unlock';
                window.showNotification('🔒 Meeting Locked (new requests will be rejected)');
            } else {
                icon.className = 'fas fa-lock-open text-[#94A3B8]';
                text.innerText = 'Lock';
                window.showNotification('🔓 Meeting Unlocked');
            }
        };

        window.admitAll = () => {
            let count = 0;
            Object.keys(window.waitingUsersMap).forEach(userId => {
                window.acceptWaitingUserSpecific(userId);
                count++;
            });
            if (count > 0) {
                window.showNotification(`👥 Admitted ${count} users`);
            } else {
                window.showNotification(`No users to admit`);
            }
        };

        window.sendHostAction = (action) => {
            if (window.sendWebRTCSignal) {
                window.sendWebRTCSignal('all', { type: 'action', action: action });
            }
            if (action === 'mute-all') window.showNotification('🎤 Muted all participants');
            if (action === 'unmute-all') window.showNotification('🎤 Unmuted all participants');
            if (action === 'stop-cams') window.showNotification('📷 Stopped all cameras');
            if (action === 'start-cams') window.showNotification('📷 Started all cameras');
        };

        window.ALL_MUTED = false;
        window.toggleMuteAll = () => {
            window.ALL_MUTED = !window.ALL_MUTED;
            const btnText = document.getElementById('mute-all-text');
            const btnIcon = document.getElementById('mute-all-icon');
            const audioOff = !document.getElementById('icon-mic-off').classList.contains('hidden');
            if (window.ALL_MUTED) {
                btnText.innerText = 'Unmute All';
                btnIcon.className = 'fas fa-microphone text-[#22C55E]';
                window.sendHostAction('mute-all');
                if (!audioOff) document.getElementById('toggle-audio').click();
            } else {
                btnText.innerText = 'Mute All';
                btnIcon.className = 'fas fa-microphone-slash';
                window.sendHostAction('unmute-all');
                if (audioOff) document.getElementById('toggle-audio').click();
            }
        };

        window.ALL_CAMS_STOPPED = false;
        window.toggleStopCamsAll = () => {
            window.ALL_CAMS_STOPPED = !window.ALL_CAMS_STOPPED;
            const btnText = document.getElementById('stop-cams-text');
            const btnIcon = document.getElementById('stop-cams-icon');
            const videoOff = !document.getElementById('icon-video-off').classList.contains('hidden');
            if (window.ALL_CAMS_STOPPED) {
                btnText.innerText = 'Start Cams';
                btnIcon.className = 'fas fa-video text-[#22C55E]';
                window.sendHostAction('stop-cams');
                if (!videoOff) document.getElementById('toggle-video').click();
            } else {
                btnText.innerText = 'Stop Cams';
                btnIcon.className = 'fas fa-video-slash';
                window.sendHostAction('start-cams');
                if (videoOff) document.getElementById('toggle-video').click();
            }
        };

        window.addEventListener('load', () => {
            if (window.Echo) {
                const safeMeetingId = window.MEETING_ID.replace(/\s+/g, '-');
                window.Echo.private(`requests.${safeMeetingId}`)
                    .listen('.JoinRequestCreated', (e) => {
                        if (window.IS_HOST) {
                            if (window.MEETING_LOCKED) {
                                window.rejectWaitingUserSpecific(e.userId);
                                return;
                            }
                            window.waitingUsersMap[e.userId] = { userId: e.userId, name: e.name };
                            window.dispatchEvent(new CustomEvent('requests-updated'));
                            
                            document.getElementById('waiting-user-name').innerText = e.name;
                            document.getElementById('waiting-room-banner').classList.remove('hidden');
                            window.currentWaitingUserId = e.userId;
                        }
                    })
                    .listen('.JoinApproved', (e) => {
                        if (e.userId === window.USER_ID) {
                            window.dispatchEvent(new CustomEvent('approved-join'));
                        }
                    });
            }

            // If not approved, show waiting overlay
            if (!window.IS_APPROVED) {
                const wo = document.getElementById('participant-waiting-overlay');
                if (wo) wo.classList.remove('hidden');
                
                window.addEventListener('approved-join', () => {
                    if (wo) {
                        wo.classList.add('opacity-0');
                        setTimeout(() => wo.classList.add('hidden'), 500);
                    }
                    window.IS_APPROVED = true;
                    window.showNotification('✅ Host admitted you!');
                    if (window.initializeUserMapping) window.initializeUserMapping();
                    if (window.connectToSignaling) window.connectToSignaling();
                });
            }
        });

        // User Mapping via Echo
        window.initializeUserMapping = () => {
            if (window.Echo) {
                window.Echo.join(`meeting.${window.MEETING_ID}`)
                    .here(users => { 
                        users.forEach(u => { if(u.id != {{ auth()->id() }}) window.userMap[u.id] = u.name; }); 
                        window.updateUINames();
                    })
                    .joining(user => { 
                        if(user.id != {{ auth()->id() }}) window.userMap[user.id] = user.name; 
                        window.updateUINames();
                        window.showNotification(`👤 ${user.name} joined`);
                    })
                    .leaving(user => {
                        if(user.id != {{ auth()->id() }}) {
                            window.showNotification(`👋 ${window.userMap[user.id] || 'Someone'} left`);
                            delete window.userMap[user.id];
                        }
                        window.updateUINames();
                    });
            }
        };

        window.addEventListener('load', () => {
            if (window.IS_APPROVED) {
                setTimeout(window.initializeUserMapping, 1000);
            }
        });

        // Helper to get remote role UI
        function getRoleBadge(userId) {
            // Simulated co-host logic
            if (window.userMap[userId]?.includes('Co-Host')) return `<p class="text-[10px] text-purple-400 tracking-wide font-bold mt-0.5">⭐ CO-HOST</p>`;
            return `<p class="text-[10px] text-[#94A3B8] font-bold mt-0.5 remote-list-status-${userId}">🟡 Away</p>`;
        }

        // HTML generator for Participant Card layout
        function getParticipantCardHTML(id, name, initial) {
            const hasControls = window.IS_HOST || window.IS_COHOST;
            return `
                <div class="flex-1 relative overflow-hidden rounded-t-[16px] bg-black">
                    <!-- Avatar Overlay -->
                    <div class="video-avatar absolute inset-0 flex items-center justify-center bg-[#1E293B] z-10 transition-opacity duration-300 opacity-0 pointer-events-none">
                        <div class="w-16 h-16 md:w-20 md:h-20 rounded-full bg-gradient-to-tr from-[#2563EB] to-blue-400 flex items-center justify-center text-3xl font-bold text-white shadow-lg avatar-text">${initial}</div>
                    </div>
                    <!-- Status Badge Overlay -->
                    <div class="absolute top-2 left-2 bg-black/60 backdrop-blur-md text-white px-2 py-1 rounded text-[10px] font-bold tracking-wider z-30 flex items-center gap-1 status-badge">
                        <span class="status-text remote-card-status-${id}">🟡 Away</span>
                    </div>

                    <div class="video-placeholder absolute inset-0 z-0"></div> <!-- WebRTC video gets inserted here -->

                    <!-- Host Controls Dropdown Menu (only if host/co-host) -->
                    ${hasControls ? `
                    <div class="absolute top-2 right-2 z-40 group cursor-pointer">
                        <div class="w-8 h-8 bg-black/60 backdrop-blur-md rounded-lg flex items-center justify-center hover:bg-black/80 transition">
                            <i class="fas fa-ellipsis-v text-white text-sm"></i>
                        </div>
                        <div class="dropdown-menu absolute top-full right-0 mt-1 w-48 bg-[#1E293B] border border-[#334155] rounded-xl shadow-xl overflow-hidden py-1">
                            <p class="px-3 py-1.5 text-[10px] font-bold text-[#94A3B8] uppercase border-b border-[#334155] mb-1">Host Actions</p>
                            <button onclick="window.showNotification('🎤 Muted ${name}')" class="w-full text-left px-4 py-2 text-xs hover:bg-[#334155] text-white flex gap-2 items-center"><i class="fas fa-microphone w-4 text-center"></i> Mute User</button>
                            <button onclick="window.showNotification('📷 Camera Stopped for ${name}')" class="w-full text-left px-4 py-2 text-xs hover:bg-[#334155] text-white flex gap-2 items-center"><i class="fas fa-video-slash w-4 text-center"></i> Stop Camera</button>
                            ${window.IS_HOST ? `
                            <button onclick="window.showNotification('👑 ${name} is Co-Host')" class="w-full text-left px-4 py-2 text-xs hover:bg-[#334155] text-white flex gap-2 items-center"><i class="fas fa-crown w-4 text-center"></i> Make Co-Host</button>
                            <button onclick="window.showNotification('🚫 Removed ${name}')" class="w-full text-left px-4 py-2 text-xs hover:bg-red-600 text-red-400 hover:text-white flex gap-2 items-center border-t border-[#334155] mt-1 pt-2"><i class="fas fa-ban w-4 text-center"></i> Remove Participant</button>
                            ` : ''}
                        </div>
                    </div>
                    ` : ''}
                </div>
                
                <!-- Bottom Info Bar -->
                <div class="h-[32px] bg-[#0F172A] border-t border-[#334155] rounded-b-[16px] flex items-center justify-between px-3 shrink-0 relative z-30">
                    <span class="user-name-label text-xs font-semibold text-white truncate max-w-[120px]">${name}</span>
                    <div class="flex items-center gap-2">
                        <div id="remote-mic-${id}" class="flex items-center justify-center transition-colors"><i class="fas fa-microphone text-[12px] text-[#22C55E] remote-mic-icon"></i></div>
                        <div id="remote-cam-${id}" class="flex items-center justify-center transition-colors"><i class="fas fa-video text-[12px] text-[#22C55E] remote-cam-icon"></i></div>
                    </div>
                </div>
            `;
        }

        // Update labels dynamically based on mapped names
        window.updateUINames = () => {
            window.dispatchEvent(new CustomEvent('participants-updated'));
            
            // Update Chat Recipient Dropdown
            const recipientSelect = document.getElementById('chat-recipient');
            if (recipientSelect) {
                const currentVal = recipientSelect.value;
                let optionsHTML = `<option value="all">Everyone</option>`;
                for (const [id, name] of Object.entries(window.userMap)) {
                    optionsHTML += `<option value="${id}">${name} (Direct Message)</option>`;
                }
                recipientSelect.innerHTML = optionsHTML;
                if (currentVal !== 'all' && window.userMap[currentVal]) {
                    recipientSelect.value = currentVal;
                } else {
                    recipientSelect.value = 'all';
                }
            }

            // Update Participants Tab
            const container = document.getElementById('participants-list-container');
            if (container) {
                let hostRoleHTML = '';
                if (window.IS_HOST) hostRoleHTML = `<p class="text-[10px] text-[#FBBF24] tracking-wide font-bold mt-0.5">👑 HOST</p>`;
                else if (window.IS_COHOST) hostRoleHTML = `<p class="text-[10px] text-purple-400 tracking-wide font-bold mt-0.5">⭐ CO-HOST</p>`;

                let html = `
                    <div class="flex items-center justify-between p-3 bg-[#1E293B] border border-[#2563EB]/50 rounded-xl">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#2563EB] to-blue-400 flex items-center justify-center text-sm font-bold text-white shadow-md">${window.USER_NAME.charAt(0).toUpperCase()}</div>
                            <div>
                                <p class="text-sm text-white font-medium">${window.USER_NAME} <span class="text-xs text-[#94A3B8] font-normal">(You)</span></p>
                                ${hostRoleHTML}
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-[#94A3B8]">
                            <i class="fas fa-microphone text-[#22C55E] text-sm" id="list-local-mic"></i>
                            <i class="fas fa-video text-[#22C55E] text-sm" id="list-local-cam"></i>
                        </div>
                    </div>
                `;
                
                for (const [id, name] of Object.entries(window.userMap)) {
                    html += `
                        <div class="flex items-center justify-between p-3 bg-[#0F172A] border border-[#334155] rounded-xl mt-1 hover:bg-[#1E293B] transition-colors group relative">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#334155] flex items-center justify-center text-sm font-bold text-white shadow-md">${name.charAt(0).toUpperCase()}</div>
                                <div>
                                    <p class="text-sm text-white font-medium">${name}</p>
                                    ${getRoleBadge(id)}
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <i class="fas fa-microphone text-[#22C55E] text-sm remote-list-mic-${id}"></i>
                                <i class="fas fa-video text-[#22C55E] text-sm remote-list-cam-${id}"></i>
                                ${(window.IS_HOST || window.IS_COHOST) ? `
                                <div class="relative cursor-pointer ml-1 hidden group-hover:block">
                                    <i class="fas fa-ellipsis-v text-[#94A3B8] hover:text-white px-1"></i>
                                    <div class="dropdown-menu absolute top-full right-0 mt-1 w-40 bg-[#1E293B] border border-[#334155] rounded-xl shadow-xl overflow-hidden py-1 z-50">
                                        <button class="w-full text-left px-3 py-1.5 text-xs hover:bg-[#334155] text-white"><i class="fas fa-microphone w-4 text-center"></i> Mute</button>
                                        <button class="w-full text-left px-3 py-1.5 text-xs hover:bg-[#334155] text-white"><i class="fas fa-video-slash w-4 text-center"></i> Stop Cam</button>
                                        ${window.IS_HOST ? `<button onclick="if(confirm('Are you sure you want to kick this user?')) { window.sendWebRTCSignal('all', { type: 'action', action: 'kick', payload: { userId: ${id} } }); }" class="w-full text-left px-3 py-1.5 text-xs hover:bg-red-600 text-red-400 hover:text-white border-t border-[#334155] mt-1 pt-1"><i class="fas fa-ban w-4 text-center"></i> Kick</button>` : ''}
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                }
                container.innerHTML = html;
            }
        };

        // Audio Analyzer for "Speaking" Green Border & Muted state simulation
        let audioContext;
        const analyzers = {};
        
        function initAudioAnalyzer() {
            if (!audioContext) audioContext = new (window.AudioContext || window.webkitAudioContext)();
            if (audioContext.state === 'suspended') audioContext.resume();
            
            function checkSpeaking() {
                document.querySelectorAll('video').forEach(video => {
                    const stream = video.srcObject;
                    const container = video.id === 'local-video' ? document.getElementById('video-container-local') : video.closest('.participant-card');
                    if(!container) return;

                    let hasAudioTrack = false;
                    let hasVideoTrack = false;
                    if (stream) {
                        if (stream.getAudioTracks().length > 0) hasAudioTrack = stream.getAudioTracks()[0].enabled;
                        if (stream.getVideoTracks().length > 0) hasVideoTrack = stream.getVideoTracks()[0].enabled;
                    }
                    
                    if (hasAudioTrack && stream) {
                        if (!analyzers[video.id]) {
                            try {
                                const source = audioContext.createMediaStreamSource(stream);
                                const analyzer = audioContext.createAnalyser();
                                analyzer.fftSize = 256;
                                source.connect(analyzer);
                                analyzers[video.id] = { analyzer, dataArray: new Uint8Array(analyzer.frequencyBinCount) };
                            } catch(e) {}
                        }
                    }

                    const userId = video.id.replace('video-container-', '').replace('video-', '');
                    const micIcon = container.querySelector('.fa-microphone, .fa-microphone-slash');
                    const statusText = container.querySelector('.status-text, .local-status-text');
                    const listStatusText = document.querySelector(`.remote-list-status-${userId}`);
                    hasAudioTrack = !!video.srcObject?.getAudioTracks().find(t => t.readyState === 'live');
                    
                    // We now rely on explicit media-state signals from webrtc.js to toggle camera/mic icons
                    // and avatar overlays, because dummy tracks always return true for hasVideoTrack.
                    // We only use this loop for the audio analyzer (speaking/away) status.
                    if (hasAudioTrack && analyzers[video.id]) {
                        const { analyzer, dataArray } = analyzers[video.id];
                        analyzer.getByteFrequencyData(dataArray);
                        const avg = dataArray.reduce((a, b) => a + b, 0) / dataArray.length;
                        
                        if (avg > 15) { // Speaking
                            container.classList.add('speaking');
                            if(statusText) statusText.innerHTML = '🟢 Speaking';
                            if(listStatusText) { listStatusText.innerHTML = '🟢 Speaking'; listStatusText.className = listStatusText.className.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                        } else {
                            container.classList.remove('speaking');
                            if(statusText) statusText.innerHTML = '🟡 Away';
                            if(listStatusText) { listStatusText.innerHTML = '🟡 Away'; listStatusText.className = listStatusText.className.replace('text-[#EF4444]', 'text-[#94A3B8]').replace('text-[#22C55E]', 'text-[#94A3B8]'); }
                        }
                    }
                });
                requestAnimationFrame(checkSpeaking);
            }
            checkSpeaking();
        }
        
        document.body.addEventListener('click', initAudioAnalyzer, { once: true });

        // Screen Share Notification Hook
        document.getElementById('toggle-screen')?.addEventListener('click', () => {
            setTimeout(() => {
                const screenBtn = document.getElementById('toggle-screen');
                if (screenBtn.querySelector('div').classList.contains('text-white')) {
                    screenBtn.querySelector('div').classList.replace('text-white', 'text-[#22C55E]');
                    window.showNotification('🖥️ You are presenting');
                } else {
                    screenBtn.querySelector('div').classList.replace('text-[#22C55E]', 'text-white');
                }
            }, 500);
        });

        document.addEventListener('DOMContentLoaded', () => {
            const videoGrid = document.getElementById('video-grid');
            const topStrip = document.getElementById('top-strip');
            const activeSpeakerContainer = document.getElementById('active-speaker-container');
            const waitingMessage = document.getElementById('waiting-message');

            const addObserver = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.addedNodes.length > 0) {
                        mutation.addedNodes.forEach((node) => {
                            if (node.id && node.id.startsWith('video-container-') && node.id !== 'video-container-local') {
                                const waitingMessage = document.getElementById('waiting-message');
                                if (waitingMessage) {
                                    waitingMessage.remove();
                                }

                                const video = node.querySelector('video');
                                const userId = node.id.replace('video-container-', '');
                                const actualName = window.userMap[userId] || 'Guest';
                                const avatarLetter = actualName.charAt(0).toUpperCase();

                                // Wipe out webrtc.js structure and use our custom Card Layout
                                node.innerHTML = getParticipantCardHTML(userId, actualName, avatarLetter);
                                
                                if (video) {
                                    video.className = "w-full h-full object-cover relative z-20 transition-opacity duration-300";
                                    const placeholder = node.querySelector('.video-placeholder');
                                    if (placeholder) {
                                        placeholder.appendChild(video);
                                    }
                                    video.play().catch(e => console.warn('Play interrupted after move:', e));
                                }
                                
                                // Clean up active speaker container just in case it's empty
                                const activeCards = activeSpeakerContainer.querySelectorAll('.participant-card');
                                
                                // Assign click handler to all remote nodes so they can be clicked if they get moved to top strip
                                node.onclick = (e) => {
                                    if(e.target.closest('.dropdown-menu') || e.target.closest('.fa-ellipsis-v')) return;
                                    
                                    const currentActive = activeSpeakerContainer.querySelector('.participant-card');
                                    if (currentActive && currentActive.id === node.id) return;

                                    if (currentActive) {
                                        currentActive.className = "participant-card relative w-[220px] h-[120px] rounded-[16px] shrink-0 border-2 border-[#334155] bg-[#1E293B] overflow-visible group hover:border-[#2563EB] transition-all duration-300 shadow-lg cursor-pointer pointer-events-auto flex flex-col";
                                        topStrip.appendChild(currentActive);
                                    }
                                    node.className = "participant-card relative w-full h-full rounded-[16px] overflow-hidden border-2 border-[#334155] bg-[#1E293B] shadow-2xl transition-all duration-300 pointer-events-auto flex flex-col";
                                    activeSpeakerContainer.appendChild(node);
                                };

                                if (activeCards.length === 0) {
                                    node.className = "participant-card relative w-full h-full rounded-[16px] overflow-hidden border-2 border-[#334155] bg-[#1E293B] shadow-2xl transition-all duration-300 pointer-events-auto flex flex-col";
                                    activeSpeakerContainer.innerHTML = '';
                                    activeSpeakerContainer.appendChild(node);
                                } else {
                                    node.className = "participant-card relative w-[220px] h-[120px] rounded-[16px] shrink-0 border-2 border-[#334155] bg-[#1E293B] overflow-visible group hover:border-[#2563EB] transition-all duration-300 shadow-lg cursor-pointer pointer-events-auto flex flex-col";
                                    topStrip.appendChild(node);
                                }
                                
                            }
                        });
                    }
                });
            });
            addObserver.observe(videoGrid, { childList: true });

            const removeObserver = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.removedNodes.length > 0) {
                        mutation.removedNodes.forEach(node => {
                            if (node.id && node.id.startsWith('video-container-') && node.id !== 'video-container-local') {
                                window.updateUINames();
                                
                                if (activeSpeakerContainer.children.length === 0) {
                                    if (topStrip.children.length > 0) {
                                        const nextSpeaker = topStrip.children[0];
                                        nextSpeaker.className = "participant-card relative w-full h-full rounded-[16px] overflow-hidden border-2 border-[#334155] bg-[#1E293B] shadow-2xl transition-all duration-300 pointer-events-auto flex flex-col";
                                        activeSpeakerContainer.appendChild(nextSpeaker);
                                    } else {
                                        if (waitingMessage) {
                                            activeSpeakerContainer.appendChild(waitingMessage);
                                            waitingMessage.style.display = 'flex';
                                        }
                                    }
                                }
                            }
                        });
                    }
                });
            });
            removeObserver.observe(document.body, { childList: true, subtree: true });

            const chatMessages = document.getElementById('chat-messages');
            const chatObserver = new MutationObserver((mutations) => {
                mutations.forEach(mutation => {
                    mutation.addedNodes.forEach(node => {
                        if (node.nodeType === 1 && node.classList.contains('bg-white')) {
                            const strong = node.querySelector('strong');
                            const span = node.querySelector('span');
                            
                            let isSelf = false;
                            let senderName = '';
                            if(strong) {
                                senderName = strong.innerText.replace(':', '').trim();
                                isSelf = senderName === window.USER_NAME;
                                strong.innerText = senderName;
                            }

                            // Intercept Hand Raise
                            if (span && span.innerText === '✋ RAISED_HAND') {
                                node.style.display = 'none';
                                if (!isSelf) {
                                    if (window.IS_HOST || window.IS_COHOST) {
                                        const rhb = document.getElementById('raise-hand-banner');
                                        document.getElementById('raise-hand-user-name').innerText = senderName;
                                        if(rhb) rhb.classList.remove('hidden');
                                    } else {
                                        window.showNotification(`✋ ${senderName} raised hand`);
                                    }
                                }
                                return;
                            }

                            if (isSelf) {
                                node.className = "bg-[#2563EB] text-white p-3 rounded-[18px] rounded-tr-[4px] text-sm self-end max-w-[85%] shadow-md break-words flex flex-col items-end gap-1 chat-bubble-enter";
                                if(strong) strong.className = "text-[11px] text-blue-200 font-semibold tracking-wide uppercase";
                            } else {
                                node.className = "bg-[#1E293B] border border-[#334155] text-white p-3 rounded-[18px] rounded-tl-[4px] text-sm self-start max-w-[85%] shadow-md break-words flex flex-col items-start gap-1 chat-bubble-enter";
                                if(strong) strong.className = "text-[11px] text-[#94A3B8] font-semibold tracking-wide uppercase";
                            }
                            if(span) span.className = "leading-relaxed text-[14px]";
                        }
                    });
                });
            });
            if(chatMessages) chatObserver.observe(chatMessages, { childList: true });
        });

        // Handle Local Video/Audio Toggles
        const localToggleVideoBtn = document.getElementById('toggle-video');
        if (localToggleVideoBtn) {
            localToggleVideoBtn.addEventListener('click', () => {
                setTimeout(() => {
                    const isVideoOff = !document.getElementById('icon-video-off').classList.contains('hidden');
                    const localVideoEl = document.getElementById('local-video');
                    const localAvatar = document.getElementById('local-avatar-overlay');
                    const icon = document.getElementById('local-cam-status-icon');
                    const listIcon = document.getElementById('list-local-cam');
                    
                    if (isVideoOff) {
                        localVideoEl.style.opacity = '0';
                        localAvatar.style.display = 'flex';
                        if(icon) { icon.classList.replace('fa-video', 'fa-video-slash'); icon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                        if(listIcon) { listIcon.classList.replace('fa-video', 'fa-video-slash'); listIcon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                    } else {
                        localVideoEl.style.opacity = '1';
                        localAvatar.style.display = 'none';
                        if(icon) { icon.classList.replace('fa-video-slash', 'fa-video'); icon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                        if(listIcon) { listIcon.classList.replace('fa-video-slash', 'fa-video'); listIcon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                    }
                }, 10);
            });
        }
        
        const localToggleAudioBtn = document.getElementById('toggle-audio');
        if (localToggleAudioBtn) {
            localToggleAudioBtn.addEventListener('click', () => {
                setTimeout(() => {
                    const isAudioOff = !document.getElementById('icon-mic-off').classList.contains('hidden');
                    const icon = document.getElementById('local-mic-status-icon');
                    const listIcon = document.getElementById('list-local-mic');
                    const statusText = document.querySelector('.local-status-text');
                    
                    if (isAudioOff) {
                        if(icon) { icon.classList.replace('fa-microphone', 'fa-microphone-slash'); icon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                        if(listIcon) { listIcon.classList.replace('fa-microphone', 'fa-microphone-slash'); listIcon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                        if(statusText) statusText.innerHTML = '🔴 Muted';
                    } else {
                        if(icon) { icon.classList.replace('fa-microphone-slash', 'fa-microphone'); icon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                        if(listIcon) { listIcon.classList.replace('fa-microphone-slash', 'fa-microphone'); listIcon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                        if(statusText) statusText.innerHTML = '🟡 Away';
                    }
                }, 10);
            });
        }

        // Handle Remote Video Avatar (Detect black frames from muted streams)
        const checkVideoStatus = () => {
            const canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            
            setInterval(() => {
                const videos = document.querySelectorAll('video');
                videos.forEach(video => {
                    if (video.id === 'local-video') return;
                    const userId = video.id.replace('video-', '');
                    const container = video.closest('.participant-card');
                    if(!container) return;

                    if (video.readyState >= 2 && video.videoWidth > 0) {
                        try {
                            ctx.drawImage(video, video.videoWidth/2, video.videoHeight/2, 1, 1, 0, 0, 1, 1);
                            const data = ctx.getImageData(0, 0, 1, 1).data;
                            const isBlack = data[0] < 5 && data[1] < 5 && data[2] < 5;
                            
                            const avatar = container.querySelector('.video-avatar');
                            const camIcon = container.querySelector('.remote-cam-icon');
                            const listCamIcon = document.querySelector(`.remote-list-cam-${userId}`);
                            
                            if (isBlack) {
                                video.style.opacity = '0';
                                if(avatar) avatar.style.opacity = '1';
                                if(camIcon) { camIcon.classList.replace('fa-video', 'fa-video-slash'); camIcon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                                if(listCamIcon) { listCamIcon.classList.replace('fa-video', 'fa-video-slash'); listCamIcon.classList.replace('text-[#22C55E]', 'text-[#EF4444]'); }
                            } else {
                                video.style.opacity = '1';
                                if(avatar) avatar.style.opacity = '0';
                                if(camIcon) { camIcon.classList.replace('fa-video-slash', 'fa-video'); camIcon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                                if(listCamIcon) { listCamIcon.classList.replace('fa-video-slash', 'fa-video'); listCamIcon.classList.replace('text-[#EF4444]', 'text-[#22C55E]'); }
                            }
                        } catch(e) {}
                    }
                });
            }, 1000);
        };
        checkVideoStatus();

    </script>

    <!-- Vanilla JS for WebRTC Logic -->
    <script src="{{ asset('js/webrtc.js') }}?v={{ time() }}"></script>
</x-app-layout>
