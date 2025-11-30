import React, { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import axios from 'axios';
import { CalendarIcon, MapPinIcon, ClockIcon, UserGroupIcon } from '@heroicons/react/24/outline';
import LoadingSpinner from '../components/common/LoadingSpinner';

const EventsPage = () => {
  const { t, i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';
  const [events, setEvents] = useState([]);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState('all'); // all, upcoming, past

  useEffect(() => {
    fetchEvents();
  }, []);

  const fetchEvents = async () => {
    try {
      const response = await axios.get(`${process.env.REACT_APP_BACKEND_URL}/api/events`);
      setEvents(response.data);
    } catch (error) {
      console.error('Error fetching events:', error);
    } finally {
      setLoading(false);
    }
  };

  const filteredEvents = events.filter(event => {
    if (filter === 'all') return true;
    const eventDate = new Date(event.event_date);
    const now = new Date();
    if (filter === 'upcoming') return eventDate >= now;
    if (filter === 'past') return eventDate < now;
    return true;
  });

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString(isAmharic ? 'am-ET' : 'en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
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
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-yellow-500 to-orange-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'ዝግጅቶች' : 'Events'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl">
            {isAmharic
              ? 'የአመታዊ ኮንፈረንሶች፣ ወርክሾፖች እና የማህበረሰብ ዝግጅቶች'
              : 'Annual conferences, workshops, and community gatherings'}
          </p>
        </div>
      </div>

      {/* Filter Tabs */}
      <div className="bg-white border-b">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex space-x-4 py-4 overflow-x-auto">
            <button
              onClick={() => setFilter('all')}
              className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                filter === 'all'
                  ? 'bg-yellow-500 text-white'
                  : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
              }`}
            >
              {isAmharic ? 'ሁሉም' : 'All Events'}
            </button>
            <button
              onClick={() => setFilter('upcoming')}
              className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                filter === 'upcoming'
                  ? 'bg-yellow-500 text-white'
                  : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
              }`}
            >
              {isAmharic ? 'ቅድመ' : 'Upcoming'}
            </button>
            <button
              onClick={() => setFilter('past')}
              className={`px-4 py-2 rounded-lg font-medium whitespace-nowrap transition ${
                filter === 'past'
                  ? 'bg-yellow-500 text-white'
                  : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
              }`}
            >
              {isAmharic ? 'ያለፉ' : 'Past'}
            </button>
          </div>
        </div>
      </div>

      {/* Events Grid */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        {filteredEvents.length === 0 ? (
          <div className="text-center py-12">
            <CalendarIcon className="h-16 w-16 text-gray-300 mx-auto mb-4" />
            <p className="text-lg text-gray-600">
              {isAmharic ? 'ምንም ዝግጅት አልተገኘም' : 'No events found'}
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            {filteredEvents.map((event) => (
              <div
                key={event.id}
                className="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow"
              >
                {event.content?.featured_image && (
                  <img
                    src={event.content.featured_image}
                    alt={isAmharic ? event.content.title_am : event.content.title_en}
                    className="w-full h-48 object-cover"
                  />
                )}
                <div className="p-6">
                  <div className="flex items-center text-yellow-600 text-sm font-semibold mb-2">
                    <CalendarIcon className="h-4 w-4 mr-1" />
                    {formatDate(event.event_date)}
                  </div>
                  <h3 className="text-xl font-bold mb-2 line-clamp-2">
                    {isAmharic ? event.content?.title_am || event.content?.title_en : event.content?.title_en}
                  </h3>
                  <p className="text-gray-600 text-sm mb-4 line-clamp-3">
                    {isAmharic ? event.content?.excerpt_am || event.content?.excerpt_en : event.content?.excerpt_en}
                  </p>
                  
                  <div className="space-y-2 mb-4">
                    {event.location_en && (
                      <div className="flex items-start text-sm text-gray-600">
                        <MapPinIcon className="h-4 w-4 mr-2 mt-0.5 flex-shrink-0" />
                        <span>{isAmharic ? event.location_am || event.location_en : event.location_en}</span>
                      </div>
                    )}
                    {event.event_mode && (
                      <div className="flex items-center text-sm text-gray-600">
                        <ClockIcon className="h-4 w-4 mr-2" />
                        <span className="capitalize">{event.event_mode}</span>
                      </div>
                    )}
                    {event.max_participants && (
                      <div className="flex items-center text-sm text-gray-600">
                        <UserGroupIcon className="h-4 w-4 mr-2" />
                        <span>{event.max_participants} {isAmharic ? 'ተሳታፊዎች' : 'participants'}</span>
                      </div>
                    )}
                  </div>

                  <button className="w-full bg-yellow-500 text-white py-2 rounded-lg font-semibold hover:bg-yellow-600 transition-colors">
                    {isAmharic ? 'ዝርዝር ይመልከቱ' : 'View Details'}
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default EventsPage;
