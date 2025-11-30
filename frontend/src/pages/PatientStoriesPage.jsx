import React, { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import axios from 'axios';
import { HeartIcon } from '@heroicons/react/24/solid';
import LoadingSpinner from '../components/common/LoadingSpinner';

const PatientStoriesPage = () => {
  const { i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';
  const [stories, setStories] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetchStories();
  }, []);

  const fetchStories = async () => {
    try {
      const response = await axios.get(
        `${process.env.REACT_APP_BACKEND_URL}/api/content?content_type=blog&tags=patient-story`
      );
      setStories(response.data);
    } catch (error) {
      console.error('Error fetching stories:', error);
    } finally {
      setLoading(false);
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
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-pink-600 to-rose-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <HeartIcon className="h-12 w-12 sm:h-16 sm:w-16 text-white mx-auto mb-4" />
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'የታካሚ ታሪኮች' : 'Patient Stories'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl mx-auto">
            {isAmharic
              ? 'የጥንካሬ ታሪኮች። ከእያንዳንዱ ምርመራ በስተጀርባ ህልሞች ያለው ልጅ አለ።'
              : 'Stories of Strength. Behind every diagnosis is a child with dreams.'}
          </p>
        </div>
      </div>

      {/* Intro Message */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div className="bg-white rounded-lg shadow-md p-6 sm:p-8 mb-8 sm:mb-12">
          <p className="text-base sm:text-lg text-gray-700 leading-relaxed text-center">
            {isAmharic
              ? 'ከእያንዳንዱ ምርመራ በስተጀርባ ህልሞች ያለው ልጅ አለ። ከእያንዳንዱ ልጅ በስተጀርባ ፍቅር እና ጥንካሬ የተሞላ ቤተሰብ አለ። ተስፋ የሚሰጡ ጉዞዎችን ያንብቡ - ሉኪሚያን ያሸነፉ ህጻናትን፣ በሲክል ሴል ቀውሶች ወቅት የተደገፉ ቤተሰቦችን፣ በመላ ኢትዮጵያ ባሉ የህክምና ማዕከላት ህይወት የሚያድን እንክብካቤ የሚያገኙ ወጣት ጀግኖችን። እያንዳንዱ ታሪክ ቀደም ብሎ መለየት እና የህክምና ተደራሽነት ህይወትን እንደሚያድን ያስታውሰናል።'
              : 'Behind every diagnosis is a child with dreams. Behind every child is a family filled with love and resilience. Read inspiring journeys of hope—from children who overcame leukemia, to families supported during sickle cell crises, to young heroes receiving life-saving care at treatment centers across Ethiopia. Each story reminds us that early diagnosis and access to care save lives.'}
          </p>
        </div>

        {/* Stories Grid */}
        {stories.length === 0 ? (
          <div className="text-center py-12">
            <HeartIcon className="h-16 w-16 text-gray-300 mx-auto mb-4" />
            <p className="text-lg text-gray-600">
              {isAmharic ? 'ታሪኮች በቅርብ ይመጣሉ' : 'Stories coming soon'}
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
            {stories.map((story) => (
              <div
                key={story.id}
                className="bg-white rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow"
              >
                {story.featured_image && (
                  <img
                    src={story.featured_image}
                    alt={isAmharic ? story.title_am || story.title_en : story.title_en}
                    className="w-full h-48 sm:h-64 object-cover"
                  />
                )}
                <div className="p-6">
                  <div className="flex items-center gap-2 mb-3">
                    <HeartIcon className="h-5 w-5 text-pink-600" />
                    <span className="text-sm font-semibold text-pink-600">
                      {isAmharic ? 'የታካሚ ታሪክ' : 'Patient Story'}
                    </span>
                  </div>
                  <h3 className="text-xl sm:text-2xl font-bold mb-3">
                    {isAmharic ? story.title_am || story.title_en : story.title_en}
                  </h3>
                  <p className="text-sm sm:text-base text-gray-600 mb-4 line-clamp-3">
                    {isAmharic ? story.excerpt_am || story.excerpt_en : story.excerpt_en}
                  </p>
                  <div 
                    className="prose prose-sm max-w-none text-gray-700 mb-4"
                    dangerouslySetInnerHTML={{
                      __html: isAmharic ? story.content_am || story.content_en : story.content_en
                    }}
                  />
                  {story.tags && story.tags.length > 0 && (
                    <div className="flex flex-wrap gap-2 pt-4 border-t">
                      {story.tags.map((tag, index) => (
                        <span
                          key={index}
                          className="px-2 py-1 bg-pink-100 text-pink-800 text-xs rounded"
                        >
                          {tag}
                        </span>
                      ))}
                    </div>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Share Your Story CTA */}
      <div className="bg-gradient-to-r from-pink-600 to-rose-600 text-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold mb-4 sm:mb-6">
            {isAmharic ? 'ታሪክዎን ያጋሩ' : 'Share Your Story'}
          </h2>
          <p className="text-base sm:text-lg lg:text-xl mb-6 sm:mb-8 max-w-2xl mx-auto">
            {isAmharic
              ? 'የእርስዎ ጉዞ ሌሎችን ሊያነሳሳ ይችላል። የእርስዎን የተስፋ ታሪክ ከእኛ ጋር ያጋሩ።'
              : 'Your journey can inspire others. Share your story of hope with us.'}
          </p>
          <a
            href="/contact"
            className="inline-block bg-white text-pink-600 px-6 sm:px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors text-sm sm:text-base"
          >
            {isAmharic ? 'ያግኙን' : 'Contact Us'}
          </a>
        </div>
      </div>
    </div>
  );
};

export default PatientStoriesPage;
