import React from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router-dom';
import {
  HeartIcon,
  UserGroupIcon,
  MegaphoneIcon,
  UserPlusIcon
} from '@heroicons/react/24/outline';

const GetInvolvedPage = () => {
  const { i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';

  const ways = [
    {
      icon: HeartIcon,
      title: isAmharic ? '💝 አሁን ይለግሱ' : '💝 Donate Now',
      description: isAmharic
        ? 'የእርስዎ አስተዋጽኦ ተስፋ ያመጣል። ምርመራዎችን፣ ስልጠናዎችን፣ የቤተሰብ ምክሮችን እና ህይወት አድን ህክምናዎችን ይደግፋል።'
        : 'Your contribution brings hope. It supports diagnostics, training, family counseling, and lifesaving treatments.',
      highlight: isAmharic ? 'አንድ ልገሳ የልጅን ህይወት ለማዳን ይረዳል።' : 'One donation can help save a child\'s life.',
      action: isAmharic ? 'አሁን ይለግሱ' : 'Donate Now',
      link: '/contact',
      color: 'bg-red-500'
    },
    {
      icon: UserGroupIcon,
      title: isAmharic ? '🙋 አባል ይሁኑ / በፈቃደኝነት ይሳተፉ' : '🙋 Become a Member / Volunteer',
      description: isAmharic
        ? 'የESPHO የባለሙያዎች፣ ተንከባካቢዎች እና ተሟጋቾች ማህበረሰብ ይቀላቀሉ። አባላት የCPD ክፍለ-ጊዜዎችን፣ የምርምር አውታረ መረቦችን እና የስልጠና እድሎችን ያገኛሉ።'
        : 'Join ESPHO\'s community of professionals, caregivers, and advocates. Members gain access to CPD sessions, research networks, and training opportunities.',
      action: isAmharic ? 'አሁን ይቀላቀሉ' : 'Join Now',
      link: '/register',
      color: 'bg-blue-500'
    },
    {
      icon: MegaphoneIcon,
      title: isAmharic ? '📣 ለፍትሃዊነት ያሳድጉ' : '📣 Advocate for Equity',
      description: isAmharic
        ? 'ለህጻናት ድምጽ ይሁኑ። በመላ ኢትዮጵያ ስለ ህጻናት ካንሰር እና የደም በሽታዎች ግንዛቤን ለማሳደግ ይረዱ።'
        : 'Be a voice for children. Help raise awareness about childhood cancer and blood disorders across Ethiopia.',
      action: isAmharic ? 'የበለጠ ይወቁ' : 'Learn More',
      link: '/about',
      color: 'bg-yellow-500'
    },
    {
      icon: UserPlusIcon,
      title: isAmharic ? '📝 የESPHO አውታረ መረብ ይቀላቀሉ' : '📝 Join ESPHO Network',
      description: isAmharic
        ? 'የህጻናት ጤና ውጤቶችን ለማሻሻል የሚሰጡ ክሊኒሻኖችን፣ ተመራማሪዎችን እና ደጋፊዎችን የሚያገናኝ የትብብር መድረክ።'
        : 'A collaborative platform connecting clinicians, researchers, and supporters dedicated to improving child health outcomes.',
      action: isAmharic ? 'የበለጠ ይወቁ' : 'Learn More',
      link: '/contact',
      color: 'bg-green-500'
    }
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'ይሳተፉ' : 'Get Involved'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl mx-auto">
            {isAmharic
              ? 'አንድ ላይ ጠንካራ። የእኛን እንቅስቃሴ ይቀላቀሉ እና ለህጻናት ህይወት ለውጥ ያድርጉ።'
              : 'Together we are stronger. Join our movement and make a difference in children\'s lives.'}
          </p>
        </div>
      </div>

      {/* Ways to Get Involved */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold text-center mb-8 sm:mb-12">
          {isAmharic ? 'የመሳተፍ መንገዶች' : 'Ways to Get Involved'}
        </h2>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
          {ways.map((way, index) => {
            const Icon = way.icon;
            return (
              <div
                key={index}
                className="bg-white rounded-lg shadow-lg p-6 sm:p-8 hover:shadow-xl transition-shadow"
              >
                <div className="flex items-start gap-4 mb-4">
                  <div className={`${way.color} p-3 rounded-lg`}>
                    <Icon className="h-6 w-6 sm:h-8 sm:w-8 text-white" />
                  </div>
                  <h3 className="text-xl sm:text-2xl font-bold flex-1">{way.title}</h3>
                </div>
                <p className="text-sm sm:text-base text-gray-700 mb-4 leading-relaxed">
                  {way.description}
                </p>
                {way.highlight && (
                  <p className="text-sm sm:text-base font-semibold text-gray-900 mb-4">
                    {way.highlight}
                  </p>
                )}
                <Link
                  to={way.link}
                  className={`inline-block ${way.color} text-white px-6 py-3 rounded-lg font-semibold hover:opacity-90 transition-opacity text-sm sm:text-base`}
                >
                  {way.action}
                </Link>
              </div>
            );
          })}
        </div>
      </div>

      {/* Inspiration Section */}
      <div className="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <div className="max-w-3xl mx-auto">
            <p className="text-2xl sm:text-3xl lg:text-4xl font-bold mb-4 sm:mb-6">
              ✨ &quot;No child should die of cancer.&quot;
            </p>
            <p className="text-xl sm:text-2xl font-semibold">
              🕊 &quot;Healing with hope. Equity for every child.&quot;
            </p>
          </div>
        </div>
      </div>

      {/* Statistics Section */}
      <div className="bg-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h2 className="text-2xl sm:text-3xl font-bold text-center mb-8 sm:mb-12">
            {isAmharic ? 'የእኛ ተጽእኖ' : 'Our Impact'}
          </h2>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-6 sm:gap-8">
            <div className="text-center p-6 bg-blue-50 rounded-lg">
              <p className="text-3xl sm:text-4xl font-bold text-blue-600 mb-2">500+</p>
              <p className="text-sm sm:text-base text-gray-700">
                {isAmharic ? 'የሰለጠኑ የጤና ባለሙያዎች' : 'Healthcare Professionals Trained'}
              </p>
            </div>
            <div className="text-center p-6 bg-green-50 rounded-lg">
              <p className="text-3xl sm:text-4xl font-bold text-green-600 mb-2">1,000+</p>
              <p className="text-sm sm:text-base text-gray-700">
                {isAmharic ? 'የተደገፉ ቤተሰቦች' : 'Families Supported'}
              </p>
            </div>
            <div className="text-center p-6 bg-purple-50 rounded-lg">
              <p className="text-3xl sm:text-4xl font-bold text-purple-600 mb-2">20+</p>
              <p className="text-sm sm:text-base text-gray-700">
                {isAmharic ? 'የአጋር ተቋማት' : 'Partner Institutions'}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default GetInvolvedPage;