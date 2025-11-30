import React, { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import axios from 'axios';
import { DocumentTextIcon, MagnifyingGlassIcon } from '@heroicons/react/24/outline';
import LoadingSpinner from '../components/common/LoadingSpinner';

const PublicationsPage = () => {
  const { t, i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';
  const [publications, setPublications] = useState([]);
  const [loading, setLoading] = useState(true);
  const [searchTerm, setSearchTerm] = useState('');
  const [filter, setFilter] = useState('all');

  useEffect(() => {
    fetchPublications();
  }, []);

  const fetchPublications = async () => {
    try {
      const response = await axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/publications`);
      setPublications(response.data);
    } catch (error) {
      console.error('Error fetching publications:', error);
    } finally {
      setLoading(false);
    }
  };

  const filteredPublications = publications.filter(pub => {
    const matchesSearch = searchTerm === '' || 
      pub.title_en?.toLowerCase().includes(searchTerm.toLowerCase()) ||
      pub.title_am?.toLowerCase().includes(searchTerm.toLowerCase()) ||
      pub.authors?.some(author => author.toLowerCase().includes(searchTerm.toLowerCase()));

    const matchesFilter = filter === 'all' || pub.publication_type === filter;

    return matchesSearch && matchesFilter;
  });

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <LoadingSpinner />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-green-600 to-teal-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'ህትመቶች' : 'Publications'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl">
            {isAmharic
              ? 'የምርምር ጽሁፎች፣ የጉዳይ ጥናቶች እና ክሊኒካዊ መመሪያዎች'
              : 'Research articles, case studies, and clinical guidelines'}
          </p>
        </div>
      </div>

      {/* Search and Filter */}
      <div className="bg-white border-b sticky top-0 z-10">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
          <div className="flex flex-col sm:flex-row gap-4">
            {/* Search */}
            <div className="flex-1">
              <div className="relative">
                <input
                  type="text"
                  placeholder={isAmharic ? 'ፈልግ...' : 'Search publications...'}
                  value={searchTerm}
                  onChange={(e) => setSearchTerm(e.target.value)}
                  className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                />
                <MagnifyingGlassIcon className="absolute left-3 top-2.5 h-5 w-5 text-gray-400" />
              </div>
            </div>

            {/* Filter */}
            <div className="flex gap-2 overflow-x-auto">
              <button
                onClick={() => setFilter('all')}
                className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                  filter === 'all'
                    ? 'bg-green-600 text-white'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                }`}
              >
                {isAmharic ? 'ሁሉም' : 'All'}
              </button>
              <button
                onClick={() => setFilter('research_article')}
                className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                  filter === 'research_article'
                    ? 'bg-green-600 text-white'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                }`}
              >
                {isAmharic ? 'ምርምር' : 'Research'}
              </button>
              <button
                onClick={() => setFilter('review_article')}
                className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                  filter === 'review_article'
                    ? 'bg-green-600 text-white'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                }`}
              >
                {isAmharic ? 'ግምገማ' : 'Review'}
              </button>
              <button
                onClick={() => setFilter('case_report')}
                className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                  filter === 'case_report'
                    ? 'bg-green-600 text-white'
                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                }`}
              >
                {isAmharic ? 'ጉዳይ' : 'Case Report'}
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Publications List */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div className="mb-6">
          <p className="text-gray-600">
            {filteredPublications.length} {isAmharic ? 'ህትመቶች' : 'publications'}
          </p>
        </div>

        {filteredPublications.length === 0 ? (
          <div className="text-center py-12">
            <DocumentTextIcon className="h-16 w-16 text-gray-300 mx-auto mb-4" />
            <p className="text-lg text-gray-600">
              {isAmharic ? 'ምንም ህትመት አልተገኘም' : 'No publications found'}
            </p>
          </div>
        ) : (
          <div className="space-y-6">
            {filteredPublications.map((pub) => (
              <div
                key={pub.id}
                className="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow"
              >
                <div className="flex items-start justify-between mb-4">
                  <div className="flex-1">
                    <div className="flex items-center gap-2 mb-2">
                      <span className="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
                        {pub.publication_type?.replace('_', ' ').toUpperCase()}
                      </span>
                      {pub.published_at && (
                        <span className="text-sm text-gray-500">
                          {new Date(pub.published_at).getFullYear()}
                        </span>
                      )}
                    </div>
                    <h3 className="text-xl font-bold mb-2 text-gray-900">
                      {isAmharic ? pub.title_am || pub.title_en : pub.title_en}
                    </h3>
                    {pub.authors && pub.authors.length > 0 && (
                      <p className="text-sm text-gray-600 mb-3">
                        {pub.authors.join(', ')}
                      </p>
                    )}
                  </div>
                </div>

                <p className="text-gray-700 mb-4 line-clamp-3">
                  {isAmharic ? pub.abstract_am || pub.abstract_en : pub.abstract_en}
                </p>

                {/* Publication Details */}
                <div className="flex flex-wrap gap-4 text-sm text-gray-600 mb-4">
                  {pub.journal_name && (
                    <span><strong>Journal:</strong> {pub.journal_name}</span>
                  )}
                  {pub.volume && (
                    <span><strong>Vol:</strong> {pub.volume}</span>
                  )}
                  {pub.issue && (
                    <span><strong>Issue:</strong> {pub.issue}</span>
                  )}
                  {pub.pages && (
                    <span><strong>Pages:</strong> {pub.pages}</span>
                  )}
                </div>

                {/* Keywords */}
                {pub.keywords && pub.keywords.length > 0 && (
                  <div className="flex flex-wrap gap-2 mb-4">
                    {pub.keywords.map((keyword, index) => (
                      <span
                        key={index}
                        className="px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded"
                      >
                        {keyword}
                      </span>
                    ))}
                  </div>
                )}

                {/* Actions */}
                <div className="flex gap-3">
                  <button className="flex-1 bg-green-600 text-white py-2 px-4 rounded-lg font-semibold hover:bg-green-700 transition-colors">
                    {isAmharic ? 'ዝርዝር ይመልከቱ' : 'View Full Text'}
                  </button>
                  {pub.doi && (
                    <button className="px-4 py-2 border border-gray-300 rounded-lg font-semibold hover:bg-gray-50 transition-colors">
                      DOI
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default PublicationsPage;
