import React, { useState, useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import axios from 'axios';
import {
  ArrowLeftIcon,
  PlusIcon,
  PencilIcon,
  TrashIcon,
  EyeIcon,
  BookOpenIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';
import LoadingSpinner from '../../components/common/LoadingSpinner';

const PublicationsManagementPage = () => {
  const navigate = useNavigate();
  const [publications, setPublications] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [editingPublication, setEditingPublication] = useState(null);
  const [formData, setFormData] = useState({
    title_en: '',
    title_am: '',
    abstract_en: '',
    abstract_am: '',
    publication_type: 'research_article',
    authors: '',
    keywords: '',
    journal_name: '',
    volume: '',
    issue: '',
    pages: '',
    doi: '',
    publication_date: ''
  });

  useEffect(() => {
    fetchPublications();
  }, []);

  const fetchPublications = async () => {
    try {
      const response = await axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/publications`);
      setPublications(response.data || []);
    } catch (error) {
      console.error('Error fetching publications:', error);
      toast.error('Failed to load publications');
    } finally {
      setLoading(false);
    }
  };

  const handleChange = (e) => {
    setFormData(prev => ({
      ...prev,
      [e.target.name]: e.target.value
    }));
  };

  const handleEdit = (publication) => {
    setEditingPublication(publication);
    setFormData({
      title_en: publication.title_en || '',
      title_am: publication.title_am || '',
      abstract_en: publication.abstract_en || '',
      abstract_am: publication.abstract_am || '',
      publication_type: publication.publication_type || 'research_article',
      authors: Array.isArray(publication.authors) ? publication.authors.join(', ') : '',
      keywords: Array.isArray(publication.keywords) ? publication.keywords.join(', ') : '',
      journal_name: publication.journal_name || '',
      volume: publication.volume || '',
      issue: publication.issue || '',
      pages: publication.pages || '',
      doi: publication.doi || '',
      publication_date: publication.publication_date?.split('T')[0] || ''
    });
    setShowModal(true);
  };

  const handleDelete = async (publicationId) => {
    if (!window.confirm('Are you sure you want to delete this publication?')) return;
    
    try {
      await axios.delete(`${process.env.REACT_APP_BACKEND_URL}/api/publications/${publicationId}`);
      toast.success('Publication deleted successfully');
      fetchPublications();
    } catch (error) {
      toast.error('Failed to delete publication');
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    
    const submitData = {
      ...formData,
      authors: formData.authors.split(',').map(a => a.trim()).filter(Boolean),
      keywords: formData.keywords.split(',').map(k => k.trim()).filter(Boolean)
    };

    try {
      if (editingPublication) {
        await axios.put(
          `${process.env.REACT_APP_BACKEND_URL}/api/publications/${editingPublication.id}`,
          submitData
        );
        toast.success('Publication updated successfully');
      } else {
        await axios.post(
          `${process.env.REACT_APP_BACKEND_URL}/api/publications`,
          submitData
        );
        toast.success('Publication created successfully');
      }
      
      setShowModal(false);
      setEditingPublication(null);
      fetchPublications();
    } catch (error) {
      toast.error(editingPublication ? 'Failed to update publication' : 'Failed to create publication');
    }
  };

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <LoadingSpinner />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Header */}
      <div className="bg-white shadow">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-4">
              <button
                onClick={() => navigate('/admin')}
                className="p-2 hover:bg-gray-100 rounded-lg transition"
              >
                <ArrowLeftIcon className="h-5 w-5" />
              </button>
              <div>
                <h1 className="text-2xl sm:text-3xl font-bold text-gray-900">Publications Management</h1>
                <p className="text-sm text-gray-600 mt-1">{publications.length} total publications</p>
              </div>
            </div>
            <button
              onClick={() => {
                setEditingPublication(null);
                setFormData({
                  title_en: '',
                  title_am: '',
                  abstract_en: '',
                  abstract_am: '',
                  publication_type: 'research_article',
                  authors: '',
                  keywords: '',
                  journal_name: '',
                  volume: '',
                  issue: '',
                  pages: '',
                  doi: '',
                  publication_date: ''
                });
                setShowModal(true);
              }}
              className="flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition"
            >
              <PlusIcon className="h-5 w-5" />
              <span className="hidden sm:inline">Add Publication</span>
            </button>
          </div>
        </div>
      </div>

      {/* Publications List */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {publications.length === 0 ? (
          <div className="bg-white rounded-lg shadow p-12 text-center">
            <BookOpenIcon className="h-16 w-16 text-gray-300 mx-auto mb-4" />
            <p className="text-lg text-gray-600 mb-4">No publications found</p>
            <button
              onClick={() => setShowModal(true)}
              className="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition"
            >
              Add First Publication
            </button>
          </div>
        ) : (
          <div className="space-y-4">
            {publications.map((publication) => (
              <div key={publication.id} className="bg-white rounded-lg shadow p-6 hover:shadow-lg transition">
                <div className="flex items-start justify-between">
                  <div className="flex-1">
                    <div className="flex items-center gap-2 mb-2">
                      <span className="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
                        {publication.publication_type?.replace('_', ' ').toUpperCase()}
                      </span>
                      {publication.publication_date && (
                        <span className="text-sm text-gray-500">
                          {new Date(publication.publication_date).getFullYear()}
                        </span>
                      )}
                    </div>
                    <h3 className="text-xl font-bold mb-2">{publication.title_en}</h3>
                    {publication.authors && publication.authors.length > 0 && (
                      <p className="text-sm text-gray-600 mb-2">
                        {publication.authors.join(', ')}
                      </p>
                    )}
                    <p className="text-gray-700 mb-3 line-clamp-2">{publication.abstract_en}</p>
                    
                    {/* Publication Details */}
                    <div className="flex flex-wrap gap-4 text-sm text-gray-600">
                      {publication.journal_name && (
                        <span><strong>Journal:</strong> {publication.journal_name}</span>
                      )}
                      {publication.volume && (
                        <span><strong>Vol:</strong> {publication.volume}</span>
                      )}
                      {publication.doi && (
                        <span><strong>DOI:</strong> {publication.doi}</span>
                      )}
                    </div>
                  </div>

                  {/* Actions */}
                  <div className="flex items-center gap-2 ml-4">
                    <Link
                      to="/publications"
                      className="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition"
                      title="View"
                    >
                      <EyeIcon className="h-5 w-5" />
                    </Link>
                    <button
                      onClick={() => handleEdit(publication)}
                      className="p-2 text-green-600 hover:bg-green-50 rounded-lg transition"
                      title="Edit"
                    >
                      <PencilIcon className="h-5 w-5" />
                    </button>
                    <button
                      onClick={() => handleDelete(publication.id)}
                      className="p-2 text-red-600 hover:bg-red-50 rounded-lg transition"
                      title="Delete"
                    >
                      <TrashIcon className="h-5 w-5" />
                    </button>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Modal */}
      {showModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
          <div className="bg-white rounded-lg max-w-3xl w-full max-h-[90vh] overflow-y-auto p-6">
            <h2 className="text-2xl font-bold mb-6">
              {editingPublication ? 'Edit Publication' : 'Add New Publication'}
            </h2>
            
            <form onSubmit={handleSubmit} className="space-y-4">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Title (English) *
                  </label>
                  <input
                    type="text"
                    name="title_en"
                    value={formData.title_en}
                    onChange={handleChange}
                    required
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Publication Type *
                  </label>
                  <select
                    name="publication_type"
                    value={formData.publication_type}
                    onChange={handleChange}
                    required
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  >
                    <option value="research_article">Research Article</option>
                    <option value="review_article">Review Article</option>
                    <option value="case_report">Case Report</option>
                    <option value="clinical_trial">Clinical Trial</option>
                    <option value="editorial">Editorial</option>
                  </select>
                </div>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Abstract (English) *
                </label>
                <textarea
                  name="abstract_en"
                  value={formData.abstract_en}
                  onChange={handleChange}
                  required
                  rows="4"
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Authors (comma-separated) *
                </label>
                <input
                  type="text"
                  name="authors"
                  value={formData.authors}
                  onChange={handleChange}
                  required
                  placeholder="Dr. John Doe, Dr. Jane Smith"
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Keywords (comma-separated)
                </label>
                <input
                  type="text"
                  name="keywords"
                  value={formData.keywords}
                  onChange={handleChange}
                  placeholder="pediatric, oncology, leukemia"
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Journal Name
                  </label>
                  <input
                    type="text"
                    name="journal_name"
                    value={formData.journal_name}
                    onChange={handleChange}
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Publication Date
                  </label>
                  <input
                    type="date"
                    name="publication_date"
                    value={formData.publication_date}
                    onChange={handleChange}
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>
              </div>

              <div className="grid grid-cols-3 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Volume
                  </label>
                  <input
                    type="text"
                    name="volume"
                    value={formData.volume}
                    onChange={handleChange}
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Issue
                  </label>
                  <input
                    type="text"
                    name="issue"
                    value={formData.issue}
                    onChange={handleChange}
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Pages
                  </label>
                  <input
                    type="text"
                    name="pages"
                    value={formData.pages}
                    onChange={handleChange}
                    placeholder="1-10"
                    className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                  />
                </div>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  DOI
                </label>
                <input
                  type="text"
                  name="doi"
                  value={formData.doi}
                  onChange={handleChange}
                  placeholder="10.1000/example.doi"
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div className="flex justify-end gap-4 mt-6">
                <button
                  type="button"
                  onClick={() => {
                    setShowModal(false);
                    setEditingPublication(null);
                  }}
                  className="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition"
                >
                  {editingPublication ? 'Update' : 'Create'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};

export default PublicationsManagementPage;
