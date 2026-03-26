const express = require('express');
const http = require('http');
const socketIo = require('socket.io');
const cors = require('cors');
const mysql = require('mysql2');

const app = express();
app.use(cors());
app.use(express.json());

const server = http.createServer(app);
const io = socketIo(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

// Database connection
const db = mysql.createConnection({
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'voice_chat_system'
});

db.connect((err) => {
    if (err) console.error('Database connection error:', err);
    console.log('Connected to database');
});

// Store rooms and participants
const rooms = new Map();
const channelRooms = new Map();

io.on('connection', (socket) => {
    console.log(`Client connected: ${socket.id}`);
    
    // Join text channel
    socket.on('join-channel', (channelId, userId, username) => {
        socket.join(`channel_${channelId}`);
        
        if (!channelRooms.has(channelId)) {
            channelRooms.set(channelId, new Map());
        }
        
        const channel = channelRooms.get(channelId);
        channel.set(socket.id, { userId, username });
        
        console.log(`${username} joined channel ${channelId}`);
        
        // Notify others in channel
        socket.to(`channel_${channelId}`).emit('user-joined-channel', { userId, username });
    });
    
    // Send message
    socket.on('send-message', async (data) => {
        const { channel_id, user_id, username, message } = data;
        
        // Save to database
        db.query(
            'INSERT INTO messages (channel_id, user_id, message) VALUES (?, ?, ?)',
            [channel_id, user_id, message],
            (err) => {
                if (err) console.error('Error saving message:', err);
            }
        );
        
        // Broadcast to channel
        io.to(`channel_${channel_id}`).emit('new-message', {
            channel_id,
            user_id,
            username,
            message,
            timestamp: new Date()
        });
    });
    
    // Voice chat room joining
    socket.on('join-voice-room', (roomId, username) => {
        socket.join(roomId);
        
        if (!rooms.has(roomId)) {
            rooms.set(roomId, new Map());
        }
        
        const room = rooms.get(roomId);
        room.set(socket.id, username);
        
        console.log(`${username} joined voice room: ${roomId}`);
        
        // Update participant count
        io.to(roomId).emit('participant-count', room.size);
        socket.to(roomId).emit('user-joined', username);
        
        // Send current participants
        const participants = Array.from(room.values());
        socket.emit('participants-update', participants);
    });
    
    // WebRTC signaling
    socket.on('offer', (roomId, offer) => {
        socket.to(roomId).emit('offer', offer);
    });
    
    socket.on('answer', (roomId, answer) => {
        socket.to(roomId).emit('answer', answer);
    });
    
    socket.on('ice-candidate', (roomId, candidate) => {
        socket.to(roomId).emit('ice-candidate', candidate);
    });
    
    // Disconnect
    socket.on('disconnect', () => {
        console.log(`Client disconnected: ${socket.id}`);
        
        // Remove from text channels
        for (let [channelId, participants] of channelRooms.entries()) {
            if (participants.has(socket.id)) {
                const { username } = participants.get(socket.id);
                participants.delete(socket.id);
                io.to(`channel_${channelId}`).emit('user-left-channel', username);
                
                if (participants.size === 0) {
                    channelRooms.delete(channelId);
                }
                break;
            }
        }
        
        // Remove from voice rooms
        for (let [roomId, participants] of rooms.entries()) {
            if (participants.has(socket.id)) {
                const username = participants.get(socket.id);
                participants.delete(socket.id);
                io.to(roomId).emit('user-left', username);
                io.to(roomId).emit('participant-count', participants.size);
                
                if (participants.size === 0) {
                    rooms.delete(roomId);
                }
                break;
            }
        }
    });
});

// API Routes
app.get('/api/messages/:channelId', (req, res) => {
    const channelId = req.params.channelId;
    db.query(
        'SELECT m.*, u.username FROM messages m JOIN users u ON m.user_id = u.id WHERE m.channel_id = ? ORDER BY m.created_at DESC LIMIT 50',
        [channelId],
        (err, results) => {
            if (err) return res.status(500).json({ error: err.message });
            res.json(results.reverse());
        }
    );
});

app.get('/api/users/online', (req, res) => {
    db.query(
        "SELECT id, username, status FROM users WHERE status = 'online' OR last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE)",
        (err, results) => {
            if (err) return res.status(500).json({ error: err.message });
            res.json(results);
        }
    );
});

const PORT = process.env.PORT || 3000;
server.listen(PORT, () => {
    console.log(`Server running on port ${PORT}`);
});