const express = require('express');
const mysql = require('mysql2/promise');
const cors = require('cors');

const app = express();
const port = 3000;

app.use(cors());
app.use(express.json());

// --- Database Connection Pool ---
const dbPool = mysql.createPool({
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'research_connect',
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
});


// --- ADVANCED PROJECT ENDPOINTS ---

// Get all projects with advanced filtering
app.get('/api/projects', async (req, res) => {
    const { category, status, q, institution } = req.query;

    let sql = `
        SELECT p.id, p.title, p.description, p.category, p.funding_goal, p.funds_raised, p.status, 
               u.full_name as researcher_name, u.institution
        FROM projects p 
        JOIN users u ON p.researcher_id = u.id
    `;

    let whereClauses = [];
    let params = [];

    if (category) {
        whereClauses.push('p.category = ?');
        params.push(category);
    }
    if (status) {
        whereClauses.push('p.status = ?');
        params.push(status);
    }
    if (institution) {
        whereClauses.push('u.institution LIKE ?');
        params.push(`%${institution}%`);
    }
    if (q) {
        whereClauses.push('(p.title LIKE ? OR p.description LIKE ?)');
        params.push(`%${q}%`, `%${q}%`);
    }

    if (whereClauses.length > 0) {
        sql += ' WHERE ' + whereClauses.join(' AND ');
    }

    sql += ' ORDER BY p.created_at DESC';

    try {
        const [rows] = await dbPool.query(sql, params);
        res.json(rows);
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Database query failed' });
    }
});

// Get single project details
app.get('/api/projects/:projectId', async (req, res) => {
    try {
        const [projectRows] = await dbPool.query('SELECT p.*, u.full_name as researcher_name FROM projects p JOIN users u ON p.researcher_id = u.id WHERE p.id = ?', [req.params.projectId]);
        if (projectRows.length === 0) {
            return res.status(404).json({ error: 'Project not found' });
        }
        res.json(projectRows[0]);
    } catch (error) {
        res.status(500).json({ error: 'Database error' });
    }
});

// Create a new project
app.post('/api/projects', async (req, res) => {
    const { researcher_id, title, description, category, funding_goal } = req.body;
    const sql = 'INSERT INTO projects (researcher_id, title, description, category, funding_goal) VALUES (?, ?, ?, ?, ?)';
    try {
        const [result] = await dbPool.query(sql, [researcher_id, title, description, category, funding_goal]);
        res.status(201).json({ id: result.insertId, message: 'Project created successfully' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to create project' });
    }
});


// --- USER & PROFILE ENDPOINTS ---

// Get public profile data for a specific user
app.get('/api/user/:userId', async (req, res) => {
    try {
        const [rows] = await dbPool.query('SELECT id, username, email, user_type, full_name, institution, bio, profile_picture_url, linkedin_url, areas_of_interest, headline FROM users WHERE id = ?', [req.params.userId]);
        if (rows.length > 0) {
            res.json(rows[0]);
        } else {
            res.status(404).json({ error: 'User not found' });
        }
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Database error' });
    }
});

// Update user profile/settings data
app.put('/api/user/:userId', async (req, res) => {
    const { fullName, institution, bio, linkedin, interests, headline } = req.body;
    const sql = 'UPDATE users SET full_name = ?, institution = ?, bio = ?, linkedin_url = ?, areas_of_interest = ?, headline = ? WHERE id = ?';
    try {
        await dbPool.query(sql, [fullName, institution, bio, linkedin, interests, headline, req.params.userId]);
        res.json({ message: 'Profile updated successfully' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to update profile' });
    }
});


// --- ENHANCED MESSAGING ENDPOINTS ---

// Get all messages for a user, with filtering and search
app.get('/api/messages/:userId', async (req, res) => {
    const userId = req.params.userId;
    const folder = req.query.folder || 'inbox'; // 'inbox', 'sent', 'trash'
    const searchQuery = req.query.q || '';

    let whereClause = '';
    let params = [];

    switch (folder) {
        case 'sent':
            whereClause = 'm.sender_id = ? AND m.status != "trashed"';
            params.push(userId);
            break;
        case 'trash':
            whereClause = '(m.sender_id = ? OR m.recipient_id = ?) AND m.status = "trashed"';
            params.push(userId, userId);
            break;
        default: // 'inbox'
            whereClause = 'm.recipient_id = ? AND m.status != "trashed"';
            params.push(userId);
            break;
    }

    if (searchQuery) {
        whereClause += ' AND (m.subject LIKE ? OR m.body LIKE ? OR sender.username LIKE ?)';
        const searchTerm = `%${searchQuery}%`;
        params.push(searchTerm, searchTerm, searchTerm);
    }

    const sql = `
        SELECT m.id, m.subject, m.body, m.sent_at, m.is_read, m.status,
               sender.id as sender_id, sender.username as sender_name,
               COALESCE(sender.profile_picture_url, CONCAT('https://placehold.co/40x40/088395/FFFFFF?text=', UPPER(SUBSTRING(sender.username, 1, 1)))) as sender_avatar,
               recipient.id as recipient_id, recipient.username as recipient_name
        FROM messages m
        JOIN users sender ON m.sender_id = sender.id
        JOIN users recipient ON m.recipient_id = recipient.id
        WHERE ${whereClause}
        ORDER BY m.sent_at DESC
    `;

    try {
        const [rows] = await dbPool.query(sql, params);
        res.json(rows);
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to fetch messages' });
    }
});

// Send a new message
app.post('/api/messages', async (req, res) => {
    const { sender_id, recipient_email, subject, body } = req.body;
    try {
        const [users] = await dbPool.query('SELECT id FROM users WHERE email = ?', [recipient_email]);
        if (users.length === 0) {
            return res.status(404).json({ error: 'Recipient email not found' });
        }
        const recipient_id = users[0].id;

        const sql = 'INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (?, ?, ?, ?)';
        await dbPool.query(sql, [sender_id, recipient_id, subject, body]);
        res.status(201).json({ message: 'Message sent successfully' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to send message' });
    }
});

// Mark a message as read
app.put('/api/messages/:messageId/read', async (req, res) => {
    try {
        await dbPool.query('UPDATE messages SET is_read = TRUE WHERE id = ?', [req.params.messageId]);
        res.json({ message: 'Message marked as read' });
    } catch (error) {
        res.status(500).json({ error: 'Database error' });
    }
});

// Move a message to the trash (or restore it)
app.put('/api/messages/:messageId/status', async (req, res) => {
    const { status } = req.body; // Expecting 'trashed' or 'active'
    if (status !== 'trashed' && status !== 'active') {
        return res.status(400).json({ error: 'Invalid status' });
    }
    try {
        await dbPool.query('UPDATE messages SET status = ? WHERE id = ?', [status, req.params.messageId]);
        res.json({ message: `Message moved to ${status}` });
    } catch (error) {
        res.status(500).json({ error: 'Database error' });
    }
});

// Get unread message count for a user
app.get('/api/messages/unread-count/:userId', async (req, res) => {
    const sql = 'SELECT COUNT(*) as unreadCount FROM messages WHERE recipient_id = ? AND is_read = FALSE AND status = "active"';
    try {
        const [rows] = await dbPool.query(sql, [req.params.userId]);
        res.json(rows[0]);
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Database error' });
    }
});


// --- FORMAL COLLABORATION REQUESTS API ---

// Create a collaboration request
app.post('/api/collaborations', async (req, res) => {
    const { project_id, collaborator_id, contribution_details } = req.body;
    const sql = 'INSERT INTO collaborations (project_id, collaborator_id, contribution_details) VALUES (?, ?, ?)';
    try {
        await dbPool.query(sql, [project_id, collaborator_id, contribution_details]);
        // TODO: Create a notification for the researcher
        res.status(201).json({ message: 'Collaboration request sent successfully.' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to send request.' });
    }
});

// Get collaboration requests for a researcher's projects
app.get('/api/collaborations/researcher/:researcherId', async (req, res) => {
    const sql = `
        SELECT c.id, c.status, c.contribution_details, p.title as project_title, u.full_name as collaborator_name
        FROM collaborations c
        JOIN projects p ON c.project_id = p.id
        JOIN users u ON c.collaborator_id = u.id
        WHERE p.researcher_id = ? AND c.status = 'pending'
    `;
    try {
        const [rows] = await dbPool.query(sql, [req.params.researcherId]);
        res.json(rows);
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to fetch requests.' });
    }
});

// Update a collaboration request status
app.put('/api/collaborations/:collabId', async (req, res) => {
    const { status } = req.body; // 'approved' or 'rejected'
    if (status !== 'approved' && status !== 'rejected') {
        return res.status(400).json({ error: 'Invalid status.' });
    }
    try {
        await dbPool.query('UPDATE collaborations SET status = ? WHERE id = ?', [status, req.params.collabId]);
        // TODO: Create a notification for the collaborator
        res.json({ message: 'Request status updated.' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to update status.' });
    }
});


// --- REVIEW SYSTEM API ---

// Get reviews for a specific project
app.get('/api/reviews/project/:projectId', async (req, res) => {
    const sql = `
        SELECT r.rating, r.comment, r.created_at, u.full_name as reviewer_name, u.profile_picture_url
        FROM reviews r
        JOIN users u ON r.reviewer_user_id = u.id
        WHERE r.project_id = ? AND r.review_type = 'project'
        ORDER BY r.created_at DESC
    `;
    try {
        const [rows] = await dbPool.query(sql, [req.params.projectId]);
        res.json(rows);
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to fetch reviews.' });
    }
});

// Create a new review
app.post('/api/reviews', async (req, res) => {
    const { project_id, review_for_user_id, reviewer_user_id, rating, comment, review_type } = req.body;
    const sql = 'INSERT INTO reviews (project_id, review_for_user_id, reviewer_user_id, rating, comment, review_type) VALUES (?, ?, ?, ?, ?, ?)';
    try {
        await dbPool.query(sql, [project_id, review_for_user_id, reviewer_user_id, rating, comment, review_type]);
        res.status(201).json({ message: 'Review submitted successfully.' });
    } catch (error) {
        console.error(error);
        res.status(500).json({ error: 'Failed to submit review.' });
    }
});


// --- Server Start ---
app.listen(port, () => {
    console.log(`Node.js API server running on http://localhost:${port}`);
});