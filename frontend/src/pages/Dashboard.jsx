import { useState, useEffect } from 'react';
import axios from 'axios';
import { Layers, CheckCircle, Clock, AlertCircle } from 'lucide-react';

const Dashboard = () => {
  const [stats, setStats] = useState({
    totalProjects: 0,
    activeProjects: 0,
    completedProjects: 0,
    totalTasks: 0,
    pendingTasks: 0,
    completedTasks: 0
  });

  useEffect(() => {
    // In a real app, this would be an API call to a specific /api/dashboard endpoint
    // For now, we'll fetch projects and tasks and compute locally
    const fetchData = async () => {
      try {
        const [projectsRes, tasksRes] = await Promise.all([
          axios.get('http://localhost:8000/api/projects.php'),
          axios.get('http://localhost:8000/api/tasks.php')
        ]);

        const projects = projectsRes.data || [];
        const tasks = tasksRes.data || [];

        setStats({
          totalProjects: projects.length,
          activeProjects: projects.filter(p => p.status === 'In Progress').length,
          completedProjects: projects.filter(p => p.status === 'Completed').length,
          totalTasks: tasks.length,
          pendingTasks: tasks.filter(t => t.status === 'Pending').length,
          completedTasks: tasks.filter(t => t.status === 'Completed').length
        });
      } catch (error) {
        console.error("Error fetching dashboard data", error);
      }
    };

    fetchData();
  }, []);

  return (
    <div>
      <div className="page-header">
        <h1 style={{ fontSize: '1.5rem', fontWeight: 'bold' }}>Dashboard Overview</h1>
      </div>

      <div className="dashboard-cards">
        <div className="stat-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div>
              <div className="stat-card-title">Total Projects</div>
              <div className="stat-card-value">{stats.totalProjects}</div>
            </div>
            <div style={{ color: 'var(--primary)', padding: 12, backgroundColor: 'rgba(79, 70, 229, 0.1)', borderRadius: 8 }}>
              <Layers size={24} />
            </div>
          </div>
        </div>
        <div className="stat-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div>
              <div className="stat-card-title">Active Projects</div>
              <div className="stat-card-value">{stats.activeProjects}</div>
            </div>
            <div style={{ color: 'var(--warning)', padding: 12, backgroundColor: 'rgba(245, 158, 11, 0.1)', borderRadius: 8 }}>
              <Clock size={24} />
            </div>
          </div>
        </div>
        <div className="stat-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div>
              <div className="stat-card-title">Completed Tasks</div>
              <div className="stat-card-value">{stats.completedTasks}</div>
            </div>
            <div style={{ color: 'var(--secondary)', padding: 12, backgroundColor: 'rgba(16, 185, 129, 0.1)', borderRadius: 8 }}>
              <CheckCircle size={24} />
            </div>
          </div>
        </div>
        <div className="stat-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div>
              <div className="stat-card-title">Pending Tasks</div>
              <div className="stat-card-value">{stats.pendingTasks}</div>
            </div>
            <div style={{ color: 'var(--danger)', padding: 12, backgroundColor: 'rgba(239, 68, 68, 0.1)', borderRadius: 8 }}>
              <AlertCircle size={24} />
            </div>
          </div>
        </div>
      </div>

      <div style={{ padding: 20, marginTop: 20, backgroundColor: 'var(--surface)', borderRadius: 12, border: '1px solid var(--border-color)' }}>
        <h3 style={{ marginBottom: 20, fontWeight: 600 }}>Welcome to the Project Management Portal</h3>
        <p style={{ color: 'var(--text-muted)' }}>
          Navigate using the sidebar to manage your projects, tasks, and team members. The premium design focuses on clarity, productivity, and an exceptional user experience.
        </p>
      </div>
    </div>
  );
};

export default Dashboard;
