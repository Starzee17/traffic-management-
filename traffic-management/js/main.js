
// Main JavaScript for Traffic Management System

// Global variables
let trafficMap = null;
let analyticsChart = null;
let updateInterval = null;

// Initialize dashboard on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
    startAutoRefresh();
});

// Initialize dashboard components
function initializeDashboard() {
    initializeMap();
    loadCongestionData();
    loadIncidents();
    initializeAnalytics();
}

// Initialize traffic map
function initializeMap() {
    const mapElement = document.getElementById('traffic-map');
    if (!mapElement) return;

    // Simulated map with intersections
    mapElement.innerHTML = `
        <div style="width: 100%; height: 100%; position: relative; background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
            <svg width="100%" height="100%" viewBox="0 0 800 500" style="position: absolute;">
                <!-- Grid lines -->
                <defs>
                    <pattern id="grid" width="50" height="50" patternUnits="userSpaceOnUse">
                        <path d="M 50 0 L 0 0 0 50" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#grid)" />

                <!-- Roads -->
                <line x1="200" y1="0" x2="200" y2="500" stroke="rgba(255,255,255,0.2)" stroke-width="8"/>
                <line x1="400" y1="0" x2="400" y2="500" stroke="rgba(255,255,255,0.2)" stroke-width="8"/>
                <line x1="600" y1="0" x2="600" y2="500" stroke="rgba(255,255,255,0.2)" stroke-width="8"/>
                <line x1="0" y1="150" x2="800" y2="150" stroke="rgba(255,255,255,0.2)" stroke-width="8"/>
                <line x1="0" y1="300" x2="800" y2="300" stroke="rgba(255,255,255,0.2)" stroke-width="8"/>

                <!-- Traffic lights at intersections -->
                ${generateTrafficLights()}
            </svg>

            <!-- Legend -->
            <div style="position: absolute; bottom: 20px; left: 20px; background: rgba(0,0,0,0.7); padding: 16px; border-radius: 8px;">
                <div style="font-size: 12px; font-weight: 600; margin-bottom: 12px;">Congestion Level</div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 16px; height: 16px; background: #10b981; border-radius: 50%;"></div>
                        <span style="font-size: 12px;">Low</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 16px; height: 16px; background: #f59e0b; border-radius: 50%;"></div>
                        <span style="font-size: 12px;">Moderate</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 16px; height: 16px; background: #ef4444; border-radius: 50%;"></div>
                        <span style="font-size: 12px;">High</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 16px; height: 16px; background: #7f1d1d; border-radius: 50%;"></div>
                        <span style="font-size: 12px;">Severe</span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Generate traffic lights with dynamic colors
function generateTrafficLights() {
    const intersections = [
        {x: 200, y: 150, level: 'moderate'},
        {x: 200, y: 300, level: 'low'},
        {x: 400, y: 150, level: 'high'},
        {x: 400, y: 300, level: 'severe'},
        {x: 600, y: 150, level: 'moderate'},
        {x: 600, y: 300, level: 'high'}
    ];

    const colors = {
        'low': '#10b981',
        'moderate': '#f59e0b',
        'high': '#ef4444',
        'severe': '#7f1d1d'
    };

    return intersections.map(int => `
        <g class="intersection" data-level="${int.level}">
            <circle cx="${int.x}" cy="${int.y}" r="20" fill="${colors[int.level]}" opacity="0.3">
                <animate attributeName="r" values="20;25;20" dur="2s" repeatCount="indefinite"/>
            </circle>
            <circle cx="${int.x}" cy="${int.y}" r="12" fill="${colors[int.level]}" stroke="white" stroke-width="2"/>
            <text x="${int.x}" y="${int.y + 35}" text-anchor="middle" fill="white" font-size="10" opacity="0.7">
                ${int.level.toUpperCase()}
            </text>
        </g>
    `).join('');
}

// Load congestion data
async function loadCongestionData() {
    const listElement = document.getElementById('congestion-list');
    if (!listElement) return;

    try {
        const response = await fetch('api/congestion.php');
        const data = await response.json();

        if (data.success) {
            renderCongestionList(data.data);
        }
    } catch (error) {
        console.error('Error loading congestion data:', error);
        // Fallback to demo data
        renderCongestionList(getDemoCongestionData());
    }
}

// Render congestion list
function renderCongestionList(data) {
    const listElement = document.getElementById('congestion-list');
    if (!listElement) return;

    listElement.innerHTML = data.map(item => `
        <div class="congestion-item">
            <div class="item-info">
                <h4>${item.name}</h4>
                <p>${item.vehicle_count} vehicles • ${item.wait_time}s wait time</p>
            </div>
            <span class="congestion-badge congestion-${item.level.toLowerCase()}">
                ${item.level}
            </span>
        </div>
    `).join('');
}

// Load incidents
async function loadIncidents() {
    const listElement = document.getElementById('incidents-list');
    if (!listElement) return;

    try {
        const response = await fetch('api/incidents.php');
        const data = await response.json();

        if (data.success) {
            renderIncidentsList(data.data);
        }
    } catch (error) {
        console.error('Error loading incidents:', error);
        renderIncidentsList(getDemoIncidentData());
    }
}

// Render incidents list
function renderIncidentsList(data) {
    const listElement = document.getElementById('incidents-list');
    if (!listElement) return;

    if (data.length === 0) {
        listElement.innerHTML = '<p style="text-align: center; color: var(--text-muted); padding: 20px;">No active incidents</p>';
        return;
    }

    listElement.innerHTML = data.map(item => `
        <div class="incident-item">
            <div class="item-info">
                <h4>${item.type.replace('_', ' ').toUpperCase()}</h4>
                <p>${item.location} • ${item.time}</p>
            </div>
            <span class="congestion-badge congestion-${getSeverityClass(item.severity)}">
                ${item.severity}
            </span>
        </div>
    `).join('');
}

// Initialize analytics chart
function initializeAnalytics() {
    const canvas = document.getElementById('analytics-chart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    analyticsChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['6 AM', '9 AM', '12 PM', '3 PM', '6 PM', '9 PM'],
            datasets: [{
                label: 'Vehicle Count',
                data: [320, 850, 650, 720, 920, 480],
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Average Speed (mph)',
                data: [45, 25, 35, 30, 20, 40],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: '#cbd5e1'
                    }
                }
            },
            scales: {
                y: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)'
                    },
                    ticks: {
                        color: '#94a3b8'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)'
                    },
                    ticks: {
                        color: '#94a3b8'
                    }
                }
            }
        }
    });
}

// Update analytics based on period
function updateAnalytics() {
    const period = document.getElementById('analytics-period').value;
    // Update chart data based on selected period
    console.log('Updating analytics for period:', period);
}

// Auto-refresh data
function startAutoRefresh() {
    updateInterval = setInterval(() => {
        loadCongestionData();
        loadIncidents();
    }, 30000); // Refresh every 30 seconds
}

// Refresh map
function refreshMap() {
    initializeMap();
    showNotification('Map refreshed successfully', 'success');
}

// UI Functions
function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('active');
}

function toggleUserMenu() {
    document.getElementById('user-dropdown').classList.toggle('active');
}

function toggleNotifications() {
    showNotification('You have 3 new notifications', 'info');
}

function showNotification(message, type = 'info') {
    // Simple notification (you can enhance this)
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 16px 20px;
        box-shadow: var(--shadow-lg);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Demo data functions
function getDemoCongestionData() {
    return [
        {
            name: 'Main St & 1st Ave',
            level: 'Moderate',
            vehicle_count: 176,
            wait_time: 45
        },
        {
            name: 'Broadway & 5th St',
            level: 'High',
            vehicle_count: 245,
            wait_time: 90
        },
        {
            name: 'Park Ave & Central Blvd',
            level: 'Severe',
            vehicle_count: 312,
            wait_time: 120
        },
        {
            name: 'Highway 101 & Oak St',
            level: 'Low',
            vehicle_count: 89,
            wait_time: 15
        }
    ];
}

function getDemoIncidentData() {
    return [
        {
            type: 'accident',
            location: 'Broadway & 5th St',
            severity: 'High',
            time: '15 mins ago'
        },
        {
            type: 'roadwork',
            location: 'Park Ave & Central Blvd',
            severity: 'Medium',
            time: '1 hour ago'
        },
        {
            type: 'congestion',
            location: 'Main St & 1st Ave',
            severity: 'Medium',
            time: '30 mins ago'
        }
    ];
}

function getSeverityClass(severity) {
    const map = {
        'Low': 'low',
        'Medium': 'moderate',
        'High': 'high',
        'Critical': 'severe'
    };
    return map[severity] || 'moderate';
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.user-menu')) {
        document.getElementById('user-dropdown')?.classList.remove('active');
    }
});

// Add CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
`;
document.head.appendChild(style);
