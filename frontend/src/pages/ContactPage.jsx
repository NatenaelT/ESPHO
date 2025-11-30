import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import {
  MapPinIcon,
  EnvelopeIcon,
  PhoneIcon,
  ClockIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';

const ContactPage = () => {
  const { i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    subject: '',
    message: ''
  });
  const [loading, setLoading] = useState(false);

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);

    // Simulate form submission
    setTimeout(() => {
      toast.success(isAmharic ? 'መልእክትዎ ተልኳል!' : 'Message sent successfully!');
      setFormData({ name: '', email: '', subject: '', message: '' });
      setLoading(false);
    }, 1000);
  };

  const contactInfo = [
    {
      icon: MapPinIcon,
      title: isAmharic ? 'አድራሻ' : 'Address',
      content: isAmharic ? 'አዲስ አበባ፣ ኢትዮጵያ' : 'Addis Ababa, Ethiopia',
      color: 'bg-blue-500'
    },
    {
      icon: EnvelopeIcon,
      title: isAmharic ? 'ኢሜል' : 'Email',
      content: 'info@espho.org',
      color: 'bg-green-500'
    },
    {
      icon: PhoneIcon,
      title: isAmharic ? 'ስልክ' : 'Phone',
      content: '+251 XXX XXX XXX',
      color: 'bg-purple-500'
    },
    {
      icon: ClockIcon,
      title: isAmharic ? 'የስራ ሰዓት' : 'Working Hours',
      content: isAmharic ? 'ሰኞ - አርብ: 9:00 - 17:00' : 'Mon - Fri: 9:00 AM - 5:00 PM',
      color: 'bg-yellow-500'
    }
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'ያግኙን' : 'Contact Us'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl mx-auto">
            {isAmharic
              ? 'ለአባልነት፣ ለበጎ ፈቃደኝነት፣ ለአጋርነት፣ ወይም ለድጋፍ፣ እኛ ለእርዳታ እዚህ ነን።'
              : 'For membership, volunteering, partnerships, or support, we are here to help.'}
          </p>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">
          {/* Contact Info */}
          <div>
            <h2 className="text-2xl sm:text-3xl font-bold mb-6 sm:mb-8">
              {isAmharic ? 'የእኛ መረጃ' : 'Get in Touch'}
            </h2>
            <div className="space-y-6">
              {contactInfo.map((info, index) => {
                const Icon = info.icon;
                return (
                  <div key={index} className="flex items-start gap-4">
                    <div className={`${info.color} p-3 rounded-lg flex-shrink-0`}>
                      <Icon className="h-6 w-6 text-white" />
                    </div>
                    <div>
                      <h3 className="font-semibold text-lg mb-1">{info.title}</h3>
                      <p className="text-gray-600">{info.content}</p>
                    </div>
                  </div>
                );
              })}
            </div>

            {/* Social Media Placeholder */}
            <div className="mt-8 sm:mt-12">
              <h3 className="font-semibold text-lg mb-4">
                {isAmharic ? 'እኛን ይከተሉን' : 'Follow Us'}
              </h3>
              <div className="flex gap-4">
                <a href="#" className="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white hover:bg-blue-700 transition">
                  F
                </a>
                <a href="#" className="w-10 h-10 bg-blue-400 rounded-full flex items-center justify-center text-white hover:bg-blue-500 transition">
                  T
                </a>
                <a href="#" className="w-10 h-10 bg-blue-700 rounded-full flex items-center justify-center text-white hover:bg-blue-800 transition">
                  in
                </a>
              </div>
            </div>
          </div>

          {/* Contact Form */}
          <div className="bg-white rounded-lg shadow-lg p-6 sm:p-8">
            <h2 className="text-2xl sm:text-3xl font-bold mb-6">
              {isAmharic ? 'መልእክት ይላኩ' : 'Send a Message'}
            </h2>
            <form onSubmit={handleSubmit} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  {isAmharic ? 'ስም' : 'Name'}
                </label>
                <input
                  type="text"
                  name="name"
                  value={formData.name}
                  onChange={handleChange}
                  required
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  {isAmharic ? 'ኢሜል' : 'Email'}
                </label>
                <input
                  type="email"
                  name="email"
                  value={formData.email}
                  onChange={handleChange}
                  required
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  {isAmharic ? 'ርዕስ' : 'Subject'}
                </label>
                <input
                  type="text"
                  name="subject"
                  value={formData.subject}
                  onChange={handleChange}
                  required
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  {isAmharic ? 'መልእክት' : 'Message'}
                </label>
                <textarea
                  name="message"
                  value={formData.message}
                  onChange={handleChange}
                  required
                  rows="5"
                  className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>

              <button
                type="submit"
                disabled={loading}
                className="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors disabled:bg-gray-400"
              >
                {loading ? (isAmharic ? 'በመላክ ላይ...' : 'Sending...') : (isAmharic ? 'መልእክት ላክ' : 'Send Message')}
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ContactPage;