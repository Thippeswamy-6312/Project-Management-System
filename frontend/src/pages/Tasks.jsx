import { useState, useEffect, useContext } from 'react';
import axios from 'axios';
import { Plus, Edit2, Trash2 } from 'lucide-react';
import { AuthContext } from '../context/AuthContext';

const Tasks = () => {
  const [tasks, setTasks] = useState([]);
  const [projects, setProjects] = useState([]);
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const { user } = useContext(AuthContext);
  
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    project_id: '',
    assigned_to: '',
    status: 'Pending',
    priority: 'Medium',
    due_date: ''
  });

  const fetchData = async () => {
    try {
      const [tasksRes, projectsRes, usersRes] = await Promise.all([
        axios.get('http://localhost:8000/api/tasks.php'),
        axios.get('http://localhost:8000/api/projects.php'),
        axios.get('http://localhost:8000/api/users.php')
      ]);
      setTasks(tasksRes.data || []);
      setProjects(projectsRes.data || []);
      setUsers(usersRes.data || []);
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      await axios.post('http://localhost/project_management_portal/backend/api/tasks.php', formData);
      setShowModal(false);
      fetchData();
      setFormData({ title: '', description: '', project_id: '', assigned_to: '', status: 'Pending', priority: 'Medium', due_date: '' });
    } catch (err) {
      console.error(err);
      alert('Error creating task');
    }
  };

  const getStatusBadge = (status) => {
    switch(status) {
      case 'Completed': return 'badge-success';
      case 'In Progress': return 'badge-primary';
      case 'Testing': return 'badge-warning';
      default: return '';
    }
  };

  return (
    <div>
      <div className="page-header">
        <h1 style={{ fontSize: '1.5rem', fontWeight: 'bold' }}>Tasks</h1>
        {(user?.role === 'Admin' || user?.role === 'Project Manager') && (
          <button className="btn btn-primary" onClick={() => setShowModal(true)}>
            <Plus size={18} /> New Task
          </button>
        )}
      </div>

      <div className="table-container">
        {loading ? (
          <div style={{ padding: 20, textAlign: 'center' }}>Loading tasks...</div>
        ) : (
          <table>
            <thead>
              <tr>
                <th>Task</th>
                <th>Project</th>
                <th>Assigned To</th>
                <th>Status</th>
                <th>Due Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {tasks.length > 0 ? tasks.map(t => (
                <tr key={t.id}>
                  <td style={{ fontWeight: 500 }}>{t.title}</td>
                  <td>{t.project_name}</td>
                  <td>{t.assigned_user_name || 'Unassigned'}</td>
                  <td><span className={`badge ${getStatusBadge(t.status)}`}>{t.status}</span></td>
                  <td>{t.due_date}</td>
                  <td>
                    <button className="btn" style={{ padding: '6px', marginRight: '8px', color: 'var(--primary)', background: 'rgba(79, 70, 229, 0.1)' }}><Edit2 size={16} /></button>
                    {(user?.role === 'Admin' || user?.role === 'Project Manager') && (
                      <button className="btn" style={{ padding: '6px', color: 'var(--danger)', background: 'rgba(239, 68, 68, 0.1)' }}><Trash2 size={16} /></button>
                    )}
                  </td>
                </tr>
              )) : (
                <tr>
                  <td colSpan="6" style={{ textAlign: 'center' }}>No tasks found.</td>
                </tr>
              )}
            </tbody>
          </table>
        )}
      </div>

      {showModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
          <div style={{ backgroundColor: 'var(--surface)', padding: 30, borderRadius: 12, width: '100%', maxWidth: 500 }}>
            <h2 style={{ marginBottom: 20, fontSize: '1.25rem', fontWeight: 'bold' }}>Create New Task</h2>
            <form onSubmit={handleSubmit}>
              <div className="form-group">
                <label className="form-label">Task Title</label>
                <input required className="form-input" value={formData.title} onChange={e => setFormData({...formData, title: e.target.value})} />
              </div>
              <div className="form-group">
                <label className="form-label">Project</label>
                <select required className="form-input" value={formData.project_id} onChange={e => setFormData({...formData, project_id: e.target.value})}>
                  <option value="">Select Project...</option>
                  {projects.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
                </select>
              </div>
              <div className="form-group">
                <label className="form-label">Assign To</label>
                <select className="form-input" value={formData.assigned_to} onChange={e => setFormData({...formData, assigned_to: e.target.value})}>
                  <option value="">Unassigned</option>
                  {users.map(u => <option key={u.id} value={u.id}>{u.name}</option>)}
                </select>
              </div>
              <div style={{ display: 'flex', gap: 16 }}>
                <div className="form-group" style={{ flex: 1 }}>
                  <label className="form-label">Due Date</label>
                  <input type="date" className="form-input" value={formData.due_date} onChange={e => setFormData({...formData, due_date: e.target.value})} />
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 12, marginTop: 24 }}>
                <button type="button" className="btn" style={{ backgroundColor: 'var(--border-color)' }} onClick={() => setShowModal(false)}>Cancel</button>
                <button type="submit" className="btn btn-primary">Create Task</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};

export default Tasks;
