require('dotenv').config();

const express = require('express');
const { connectDB } = require('./config/mongodb');

const app = express();
app.use(express.json({ limit: '10kb' }));

app.get('/api/mongodb/status', async (req, res) => {
    try {
        const db = await connectDB();
        const result = await db.command({ ping: 1 });
        res.json({
            success: true,
            message: 'MongoDB Atlas Connected',
            database: 'imtiyazsirnotes',
            ping: result.ok
        });
    } catch (error) {
        res.status(500).json({ success: false, message: error.message });
    }
});

app.get('/api/mongodb/test-data', async (req, res) => {
    try {
        const db = await connectDB();
        const data = await db.collection('connection_tests')
            .find({})
            .sort({ createdAt: -1 })
            .toArray();
        res.json({ success: true, count: data.length, data });
    } catch (error) {
        res.status(500).json({ success: false, message: error.message });
    }
});

app.post('/api/mongodb/visitor', async (req, res) => {
    try {
        const { visitorHash, page } = req.body;

        if (
            typeof visitorHash !== 'string' ||
            !/^[a-f0-9]{64}$/.test(visitorHash) ||
            typeof page !== 'string' ||
            !page.startsWith('/') ||
            page.length > 255
        ) {
            return res.status(400).json({
                success: false,
                message: 'Invalid visitor data'
            });
        }

        const db = await connectDB();
        await db.collection('website_visitors').insertOne({
            visitorHash,
            page,
            visitedAt: new Date()
        });

        res.json({ success: true, message: 'Visitor saved to MongoDB' });
    } catch (error) {
        res.status(500).json({ success: false, message: error.message });
    }
});

app.get('/api/mongodb/visitors', async (req, res) => {
    try {
        const db = await connectDB();
        const collection = db.collection('website_visitors');

        const data = await collection.find(
            {},
            { projection: { visitorHash: 0 } }
        ).sort({ visitedAt: -1 }).limit(100).toArray();

        const total = await collection.countDocuments();

        res.json({
            success: true,
            totalVisitors: total,
            showing: data.length,
            data
        });
    } catch (error) {
        res.status(500).json({ success: false, message: error.message });
    }
});

// MongoDB dashboard analytics
app.get('/api/mongodb/analytics', async (req, res) => {
    try {
        const db = await connectDB();
        const collection = db.collection('website_visitors');

        const startToday = new Date();
        startToday.setHours(0, 0, 0, 0);

        const totalViews = await collection.countDocuments();
        const totalVisitors = await collection.distinct('visitorHash')
            .then(values => values.length);

        const todayViews = await collection.countDocuments({
            visitedAt: { $gte: startToday }
        });

        const todayVisitors = await collection.distinct('visitorHash', {
            visitedAt: { $gte: startToday }
        }).then(values => values.length);

        const days = await collection.aggregate([
            {
                $match: {
                    visitedAt: {
                        $gte: new Date(Date.now() - 7 * 24 * 60 * 60 * 1000)
                    }
                }
            },
            {
                $group: {
                    _id: {
                        $dateToString: {
                            format: '%Y-%m-%d',
                            date: '$visitedAt',
                            timezone: 'Asia/Kolkata'
                        }
                    },
                    views: { $sum: 1 },
                    visitors: { $addToSet: '$visitorHash' }
                }
            },
            { $sort: { _id: 1 } },
            {
                $project: {
                    _id: 0,
                    visit_date: '$_id',
                    views: 1,
                    visitors: { $size: '$visitors' }
                }
            }
        ]).toArray();

        const recent = await collection.find(
            {},
            { projection: { visitorHash: 0, _id: 0 } }
        ).sort({ visitedAt: -1 }).limit(10).toArray();

        res.json({
            success: true,
            source: 'MongoDB Atlas',
            today: {
                views: todayViews,
                visitors: todayVisitors
            },
            total: {
                views: totalViews,
                visitors: totalVisitors
            },
            days,
            recent
        });
    } catch (error) {
        res.status(500).json({
            success: false,
            message: 'MongoDB analytics failed'
        });
    }
});

const PORT = 3000;
app.listen(PORT, '127.0.0.1', () => {
    console.log(`MongoDB API running on port ${PORT}`);
});
