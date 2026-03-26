let localStream;
let peerConnection;
let socket;
let currentRoomId;
let currentUsername;
let participants = new Map();

const configuration = {
    iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        { urls: 'stun:stun2.l.google.com:19302' },
        {
            urls: 'turn:openrelay.metered.ca:80',
            username: 'openrelayproject',
            credential: 'openrelayproject'
        }
    ]
};

// DOM Elements
const muteBtn = document.getElementById('muteBtn');
const leaveBtn = document.getElementById('leaveBtn');
const statusIndicator = document.getElementById('statusIndicator');
const participantCountSpan = document.getElementById('participantCount');
const participantsList = document.getElementById('participantsList');

// Debug logging
function debugLog(message) {
    console.log(message);
    const debugInfo = document.getElementById('debugInfo');
    if (debugInfo && debugInfo.style.display !== 'none') {
        const logEntry = document.createElement('div');
        logEntry.textContent = `[${new Date().toLocaleTimeString()}] ${message}`;
        debugInfo.appendChild(logEntry);
        debugInfo.scrollTop = debugInfo.scrollHeight;
    }
}

async function startVoice(roomId, username) {
    currentRoomId = roomId;
    currentUsername = username;
    
    debugLog(`Starting voice chat in room: ${roomId} as ${username}`);
    updateStatus('Initializing...');
    
    try {
        // Connect to signaling server
        socket = io(signalingServerUrl, {
            transports: ['websocket', 'polling']
        });
        
        socket.on('connect', () => {
            debugLog('Connected to signaling server');
            updateStatus('Connected, requesting microphone...');
        });
        
        // Get local audio stream
        localStream = await navigator.mediaDevices.getUserMedia({
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true
            }
        });
        
        debugLog('Microphone access granted');
        updateStatus('Microphone ready, joining room...');
        
        // Setup WebRTC
        peerConnection = new RTCPeerConnection(configuration);
        
        // Add local tracks
        localStream.getTracks().forEach(track => {
            peerConnection.addTrack(track, localStream);
            debugLog(`Added track: ${track.kind}`);
        });
        
        // Handle incoming remote tracks
        peerConnection.ontrack = (event) => {
            debugLog(`Received remote track from ${event.streams[0].id}`);
            const remoteAudio = new Audio();
            remoteAudio.srcObject = event.streams[0];
            remoteAudio.autoplay = true;
            remoteAudio.play().catch(e => debugLog(`Audio play error: ${e}`));
        };
        
        // Handle ICE candidates
        peerConnection.onicecandidate = (event) => {
            if (event.candidate) {
                debugLog(`Sending ICE candidate`);
                socket.emit('ice-candidate', currentRoomId, event.candidate);
            }
        };
        
        // Handle connection state changes
        peerConnection.onconnectionstatechange = () => {
            debugLog(`Connection state: ${peerConnection.connectionState}`);
            if (peerConnection.connectionState === 'connected') {
                updateStatus('Connected to voice chat');
            } else if (peerConnection.connectionState === 'disconnected') {
                updateStatus('Disconnected - reconnecting...');
            }
        };
        
        // Socket event handlers
        socket.on('user-joined', (userId) => {
            debugLog(`User joined: ${userId}`);
            addParticipant(userId);
            createAndSendOffer();
        });
        
        socket.on('user-left', (userId) => {
            debugLog(`User left: ${userId}`);
            removeParticipant(userId);
        });
        
        socket.on('offer', async (offer) => {
            debugLog(`Received offer from peer`);
            await peerConnection.setRemoteDescription(new RTCSessionDescription(offer));
            const answer = await peerConnection.createAnswer();
            await peerConnection.setLocalDescription(answer);
            socket.emit('answer', currentRoomId, answer);
            debugLog(`Sent answer to peer`);
        });
        
        socket.on('answer', async (answer) => {
            debugLog(`Received answer from peer`);
            await peerConnection.setRemoteDescription(new RTCSessionDescription(answer));
        });
        
        socket.on('ice-candidate', async (candidate) => {
            debugLog(`Received ICE candidate`);
            try {
                await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
            } catch (e) {
                debugLog(`Error adding ICE candidate: ${e}`);
            }
        });
        
        socket.on('participants-update', (participantList) => {
            debugLog(`Participants update: ${participantList.length} users`);
            updateParticipantsList(participantList);
        });
        
        // Join the room
        socket.emit('join-voice-room', currentRoomId, currentUsername);
        addParticipant(currentUsername);
        
        // Create initial offer after a short delay
        setTimeout(() => {
            if (peerConnection && peerConnection.signalingState === 'stable') {
                createAndSendOffer();
            }
        }, 1000);
        
        // Update mute button
        muteBtn.onclick = toggleMute;
        leaveBtn.onclick = leaveCall;
        
    } catch (error) {
        debugLog(`Error: ${error.message}`);
        updateStatus(`Error: ${error.message}`, true);
        console.error(error);
    }
}

async function createAndSendOffer() {
    try {
        if (peerConnection.signalingState !== 'stable') {
            debugLog(`Cannot create offer: signaling state is ${peerConnection.signalingState}`);
            return;
        }
        
        const offer = await peerConnection.createOffer();
        await peerConnection.setLocalDescription(offer);
        socket.emit('offer', currentRoomId, offer);
        debugLog(`Created and sent offer`);
    } catch (error) {
        debugLog(`Error creating offer: ${error}`);
    }
}

function toggleMute() {
    if (localStream) {
        const audioTrack = localStream.getAudioTracks()[0];
        audioTrack.enabled = !audioTrack.enabled;
        muteBtn.innerHTML = audioTrack.enabled ? 
            '<span class="icon">🎤</span><span>Mute</span>' : 
            '<span class="icon">🔇</span><span>Unmute</span>';
        debugLog(`Microphone ${audioTrack.enabled ? 'unmuted' : 'muted'}`);
    }
}

function leaveCall() {
    debugLog('Leaving voice chat');
    if (peerConnection) {
        peerConnection.close();
    }
    if (localStream) {
        localStream.getTracks().forEach(track => track.stop());
    }
    if (socket) {
        socket.disconnect();
    }
    window.location.href = 'index.php';
}

function updateStatus(message, isError = false) {
    if (statusIndicator) {
        statusIndicator.innerHTML = `
            <div class="pulse" style="background: ${isError ? '#ff4757' : '#4cd964'}"></div>
            <span>${message}</span>
        `;
    }
}

function addParticipant(username) {
    if (!participants.has(username)) {
        participants.set(username, true);
        updateParticipantsList();
    }
}

function removeParticipant(username) {
    participants.delete(username);
    updateParticipantsList();
}

function updateParticipantsList() {
    if (participantsList) {
        const participantArray = Array.from(participants.keys());
        participantsList.innerHTML = participantArray.map(p => `<li>${p === currentUsername ? '👤 ' : '👥 '}${p}</li>`).join('');
        if (participantCountSpan) {
            participantCountSpan.textContent = participantArray.length;
        }
    }
}

// Initialize voice chat
if (roomId && username && signalingServerUrl) {
    startVoice(roomId, username);
} else {
    console.error('Missing required parameters');
    if (!signalingServerUrl) {
        document.body.innerHTML += '<div style="color:red;padding:20px;">Error: Signaling server URL not configured. Please update voice-chat.php with your backend URL.</div>';
    }
}