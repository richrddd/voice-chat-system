const express = require('express');
const http = require('http');
const socketIo = require('socket.io');
const cors = require('cors');

const app = express();
app.use(cors());
app.use(express.json());

const server = http.createServer(app);
const io = socketIo(server, {
    cors: {
        origin: "*", // Update with your Netlify URL after deployment
        methods: ["GET", "POST"],
        credentials: true
    }
});

// Store rooms and participants
const rooms = new Map();

io.on('connection', (socket) => {
    console.log(`Client connected: ${socket.id}`);
    
    socket.on('join-voice-room', (roomId, username) => {
        socket.join(roomId);
        
        if (!rooms.has(roomId)) {
            rooms.set(roomId, new Map());
        }
        
        const room = rooms.get(roomId);
        room.set(socket.id, username);
        
        console.log(`${username} joined room: ${roomId}`);
        
        // Notify others in room
        socket.to(roomId).emit('user-joined', username);
        
        // Send current participants to the new user
        const participants = Array.from(room.values());
        socket.emit('participants-update', participants);
        
        // Update participant count for everyone
        io.to(roomId).emit('participants-update', participants);
    });
    
    socket.on('offer', (roomId, offer) => {
        console.log(`Offer sent in room: ${roomId}`);
        socket.to(roomId).emit('offer', offer);
    });
    
    socket.on('answer', (roomId, answer) => {
        console.log(`Answer sent in room: ${roomId}`);
        socket.to(roomId).emit('answer', answer);
    });
    
    socket.on('ice-candidate', (roomId, candidate) => {
        console.log(`ICE candidate sent in room: ${roomId}`);
        socket.to(roomId).emit('ice-candidate', candidate);
    });
    
    socket.on('disconnect', () => {
        console.log(`Client disconnected: ${socket.id}`);
        
        // Find and remove from all rooms
        for (let [roomId, participants] of rooms.entries()) {
            if (participants.has(socket.id)) {
                const username = participants.get(socket.id);
                participants.delete(socket.id);
                
                console.log(`${username} left room: ${roomId}`);
                
                // Notify others
                socket.to(roomId).emit('user-left', username);
                
                // Update participant list for remaining users
                const updatedParticipants = Array.from(participants.values());
                io.to(roomId).emit('participants-update', updatedParticipants);
                
                // Remove empty rooms
                if (participants.size === 0) {
                    rooms.delete(roomId);
                    console.log(`Room ${roomId} deleted (empty)`);
                }
                break;
            }
        }
    });
});

// Health check endpoint
app.get('/health', (req, res) => {
    res.json({ status: 'ok', rooms: rooms.size });
});

// Get room info
app.get('/rooms', (req, res) => {
    const roomInfo = {};
    for (let [roomId, participants] of rooms.entries()) {
        roomInfo[roomId] = {
            participants: participants.size,
            users: Array.from(participants.values())
        };
    }
    res.json(roomInfo);
});

const PORT = process.env.PORT || 3000;
server.listen(PORT, () => {
    console.log(`Signaling server running on port ${PORT}`);
    console.log(`Health check: http://localhost:${PORT}/health`);
});