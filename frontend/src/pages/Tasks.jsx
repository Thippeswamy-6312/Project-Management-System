import { useState, useEffect } from 'react';
import axios from 'axios';
import { Plus, Edit2, Trash2 } from 'lucide-react';

const Tasks = () => {
  const [tasks, setTasks] = useState([]);
  const [projects, setProjects] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState(null);
  
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    project_id: '',
    status: 'Pending',
    priority: 'Medium',
    due_date: ''
  });

  const fetchData = async () => {
    try {
      const [tasksRes, projectsRes] = await Promise.all([
        axios.get('http://localhost:8000/api/tasks.php'),
        axios.get('http://localhost:8000/api/projects.php')
      ]);
      setTasks(tasksRes.data || []);
      setProjects(projectsRes.data || []);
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
      if (editingId) {
        await axios.put(`http://localhost:8000/api/tasks.php?id=${editingId}`, formData);
      } else {
        await axios.post('http://localhost:8000/api/tasks.php', formData);
      }
      setShowModal(false);
      setEditingId(null);
      fetchData();
      setFormData({ title: '', description: '', project_id: '', status: 'Pending', priority: 'Medium', due_date: '' });
    } catch (err) {
      console.error(err);
      alert(editingId ? 'Error updating task' : 'Error creating task');
    }
  };

  const handleEdit = (task) => {
    setEditingId(task.id);
    setFormData({
      title: task.title || '',
      description: task.description || '',
      project_id: task.project_id || '',
      status: task.status || 'Pending',
      priority: task.priority || 'Medium',
      due_date: task.due_date || ''
    });
    setShowModal(true);
  };

  const closeModal = () => {
    setShowModal(false);
    setEditingId(null);
    setFormData({ title: '', description: '', project_id: '', status: 'Pending', priority: 'Medium', due_date: '' });
  };

  const handleDelete = async (id) => {
    if (window.confirm('Are you sure you want to delete this task?')) {
      try {
        await axios.delete(`http://localhost:8000/api/tasks.php?id=${id}`);
        fetchData();
      } catch (err) {
        console.error(err);
        alert('Error deleting task');
      }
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
        <button className="btn btn-primary" onClick={() => setShowModal(true)}>
          <Plus size={18} /> New Task
        </button>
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
                  <td><span className={`badge ${getStatusBadge(t.status)}`}>{t.status}</span></td>
                  <td>{t.due_date}</td>
                  <td>
                    <button className="btn" style={{ padding: '6px', marginRight: '8px', color: 'var(--primary)', background: 'rgba(79, 70, 229, 0.1)' }} onClick={() => handleEdit(t)}><Edit2 size={16} /></button>
                    <button className="btn" style={{ padding: '6px', color: 'var(--danger)', background: 'rgba(239, 68, 68, 0.1)' }} onClick={() => handleDelete(t.id)}><Trash2 size={16} /></button>
                  </td>
                </tr>
              )) : (
                <tr>
                  <td colSpan="5" style={{ textAlign: 'center' }}>No tasks found.</td>
                </tr>
              )}
            </tbody>
          </table>
        )}
      </div>

      {showModal && (
        <div style={{ position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 }}>
          <div style={{ backgroundColor: 'var(--surface)', padding: 30, borderRadius: 12, width: '100%', maxWidth: 500 }}>
            <h2 style={{ marginBottom: 20, fontSize: '1.25rem', fontWeight: 'bold' }}>{editingId ? 'Edit Task' : 'Create New Task'}</h2>
            <form onSubmit={handleSubmit}>
              <div className="form-group">
                <label className="form-label">Task Title</label>
                <input required className="form-input" value={formData.title} onChange={e => setFormData({...formData, title: e.target.value})} />
              </div>
              <div className="form-group">
                <label className="form-label">Description</label>
                <textarea className="form-input" value={formData.description} onChange={e => setFormData({...formData, description: e.target.value})} rows="3"></textarea>
              </div>
              <div className="form-group">
                <label className="form-label">Project</label>
                <select required className="form-input" value={formData.project_id} onChange={e => setFormData({...formData, project_id: e.target.value})}>
                  <option value="">Select Project...</option>
                  {projects.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
                </select>
              </div>
              <div style={{ display: 'flex', gap: 16 }}>
                <div className="form-group" style={{ flex: 1 }}>
                  <label className="form-label">Status</label>
                  <select className="form-input" value={formData.status} onChange={e => setFormData({...formData, status: e.target.value})}>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Testing">Testing</option>
                    <option value="Completed">Completed</option>
                  </select>
                </div>
                <div className="form-group" style={{ flex: 1 }}>
                  <label className="form-label">Priority</label>
                  <select className="form-input" value={formData.priority} onChange={e => setFormData({...formData, priority: e.target.value})}>
                    <option value="Low">Low</option>
                    <option value="Medium">Medium</option>
                    <option value="High">High</option>
                    <option value="Critical">Critical</option>
                  </select>
                </div>
              </div>
              <div style={{ display: 'flex', gap: 16 }}>
                <div className="form-group" style={{ flex: 1 }}>
                  <label className="form-label">Due Date</label>
                  <input type="date" className="form-input" value={formData.due_date} onChange={e => setFormData({...formData, due_date: e.target.value})} />
                </div>
              </div>
              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 12, marginTop: 24 }}>
                <button type="button" className="btn" style={{ backgroundColor: 'var(--border-color)' }} onClick={closeModal}>Cancel</button>
                <button type="submit" className="btn btn-primary">{editingId ? 'Save Changes' : 'Create Task'}</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};

export default Tasks;
