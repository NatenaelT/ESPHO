import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from 'react-i18next';
import { contentService } from '../services/contentService';
import LoadingSpinner from '../components/common/LoadingSpinner';
import {
  MagnifyingGlassIcon,
  FunnelIcon,
  HeartIcon,
  EyeIcon,
  CalendarIcon
} from '@heroicons/react/24/outline';
import { HeartIcon as HeartSolidIcon } from '@heroicons/react/24/solid';

const BlogsPage = () => {
  const { t, i18n } = useTranslation();
  const [blogs, setBlogs] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('');
  const [sortBy, setSortBy] = useState('latest');

  useEffect(() => {
    fetchData();
  }, []);

  const fetchData = async () => {
    try {
      const [blogsData, categoriesData] = await Promise.all([
        contentService.listContent({ content_type: 'blog', status: 'published', limit: 50 }),
        contentService.getCategories()
      ]);
      setBlogs(blogsData.data || []);
      setCategories(categoriesData || []);
    } catch (error) {
      console.error('Error fetching data:', error);
    } finally {
      setLoading(false);
    }
  };

  const filteredBlogs = blogs
    .filter(blog => {
      const title = i18n.language === 'am' ? blog.title_am || blog.title_en : blog.title_en;
      const matchesSearch = title.toLowerCase().includes(searchTerm.toLowerCase());
      const matchesCategory = !selectedCategory || blog.tags?.includes(selectedCategory);
      return matchesSearch && matchesCategory;
    })
    .sort((a, b) => {
      if (sortBy === 'latest') {
        return new Date(b.published_at) - new Date(a.published_at);
      } else if (sortBy === 'popular') {
        return (b.views || 0) - (a.views || 0);
      } else if (sortBy === 'liked') {
        return (b.likes || 0) - (a.likes || 0);
      }
      return 0;
    });

  const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString(i18n.language === 'am' ? 'am-ET' : 'en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  };

  if (loading) {
    return (
      <div className=\"min-h-screen flex items-center justify-center\">
        <LoadingSpinner size=\"lg\" />
      </div>
    );
  }

  return (
    <div className=\"min-h-screen bg-gray-50 py-8\">
      <div className=\"max-w-7xl mx-auto px-4 sm:px-6 lg:px-8\">
        {/* Header */}
        <div className=\"mb-8\">
          <h1 className=\"text-4xl font-bold text-gray-900 mb-2\">
            {t('nav.home')} - Blogs & News
          </h1>
          <p className=\"text-gray-600\">
            Stay updated with the latest in pediatric hemato-oncology
          </p>
        </div>

        {/* Filters */}
        <div className=\"bg-white rounded-lg shadow p-6 mb-8\">
          <div className=\"grid grid-cols-1 md:grid-cols-3 gap-4\">
            {/* Search */}
            <div className=\"relative\">
              <MagnifyingGlassIcon className=\"absolute left-3 top-3 h-5 w-5 text-gray-400\" />
              <input
                type=\"text\"
                placeholder=\"Search blogs...\"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className=\"pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary\"
              />
            </div>

            {/* Category Filter */}
            <div className=\"relative\">
              <FunnelIcon className=\"absolute left-3 top-3 h-5 w-5 text-gray-400\" />
              <select
                value={selectedCategory}
                onChange={(e) => setSelectedCategory(e.target.value)}
                className=\"pl-10 w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary appearance-none bg-white\"
              >
                <option value=\"\">All Categories</option>
                {categories.map(cat => (
                  <option key={cat.id} value={cat.slug}>
                    {i18n.language === 'am' ? cat.name_am || cat.name_en : cat.name_en}
                  </option>
                ))}
              </select>
            </div>

            {/* Sort By */}
            <select
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value)}
              className=\"w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary appearance-none bg-white\"
            >
              <option value=\"latest\">Latest First</option>
              <option value=\"popular\">Most Viewed</option>
              <option value=\"liked\">Most Liked</option>
            </select>
          </div>
        </div>

        {/* Results Count */}
        <div className=\"mb-4 text-gray-600\">
          Showing {filteredBlogs.length} {filteredBlogs.length === 1 ? 'result' : 'results'}
        </div>

        {/* Blog Grid */}
        {filteredBlogs.length === 0 ? (
          <div className=\"text-center py-12\">
            <p className=\"text-gray-500 text-lg\">No blogs found</p>
          </div>
        ) : (
          <div className=\"grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6\">
            {filteredBlogs.map(blog => {
              const title = i18n.language === 'am' ? blog.title_am || blog.title_en : blog.title_en;
              const excerpt = i18n.language === 'am' ? blog.excerpt_am || blog.excerpt_en : blog.excerpt_en;
              
              return (
                <div key={blog.id} className=\"bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow\">
                  {/* Featured Image */}
                  {blog.featured_image && (
                    <img
                      src={blog.featured_image}
                      alt={title}
                      className=\"w-full h-48 object-cover\"
                    />
                  )}
                  
                  {/* Content */}
                  <div className=\"p-6\">
                    {/* Tags */}
                    {blog.tags && blog.tags.length > 0 && (
                      <div className=\"flex flex-wrap gap-2 mb-3\">
                        {blog.tags.slice(0, 2).map((tag, idx) => (
                          <span
                            key={idx}
                            className=\"px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full\"
                          >
                            {tag}
                          </span>
                        ))}
                      </div>
                    )}

                    {/* Title */}
                    <Link to={`/blog/${blog.slug}`}>
                      <h3 className=\"text-xl font-semibold text-gray-900 mb-2 hover:text-primary line-clamp-2\">
                        {title}
                      </h3>
                    </Link>

                    {/* Excerpt */}
                    {excerpt && (
                      <p className=\"text-gray-600 mb-4 line-clamp-3\">{excerpt}</p>
                    )}

                    {/* Meta */}
                    <div className=\"flex items-center justify-between text-sm text-gray-500\">
                      <div className=\"flex items-center space-x-4\">
                        <div className=\"flex items-center space-x-1\">
                          <EyeIcon className=\"h-4 w-4\" />
                          <span>{blog.views || 0}</span>
                        </div>
                        <div className=\"flex items-center space-x-1\">
                          <HeartIcon className=\"h-4 w-4\" />
                          <span>{blog.likes || 0}</span>
                        </div>
                      </div>
                      <div className=\"flex items-center space-x-1\">
                        <CalendarIcon className=\"h-4 w-4\" />
                        <span>{formatDate(blog.published_at)}</span>
                      </div>
                    </div>

                    {/* Read More */}
                    <Link
                      to={`/blog/${blog.slug}`}
                      className=\"mt-4 inline-block text-primary hover:text-blue-700 font-medium\"
                    >
                      Read More →
                    </Link>
                  </div>
                </div>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
};

export default BlogsPage;
