import React from 'react';
import { useTranslation } from 'react-i18next';
import { 
  BeakerIcon,
  AcademicCapIcon,
  UserGroupIcon,
  MegaphoneIcon,
  ChartBarIcon,
  HeartIcon
} from '@heroicons/react/24/outline';

const ServicesPage = () => {
  const { i18n } = useTranslation();
  const isAmharic = i18n.language === 'am';

  const services = [
    {
      icon: BeakerIcon,
      title: isAmharic ? '1. ክሊኒካዊ ድጋፍ እና መመሪያዎች' : '1. Clinical Support & Guidelines',
      items: isAmharic ? [
        'ደረጃውን የጠበቀ የምርመራ እና የህክምና ፕሮቶኮሎች',
        'ብሄራዊ የማጣቀሻ መንገዶች',
        'የብዙ ዘርፍ እንክብካቤ ሞዴሎች'
      ] : [
        'Standardized diagnosis and treatment protocols',
        'National referral pathways',
        'Multidisciplinary care models'
      ],
      color: 'bg-blue-500'
    },
    {
      icon: AcademicCapIcon,
      title: isAmharic ? '2. አቅም ግንባታ' : '2. Capacity Building',
      items: isAmharic ? [
        'ለህጻናት ሐኪሞች፣ ነርሶች፣ የላብራቶሪ ባለሙያዎች እና ነዋሪዎች ስልጠና',
        'የእርዳታ እና የስኮላርሺፕ ድጋፍ',
        'ቀጣይነት ያለው ሙያዊ ልማት (CPD) ፕሮግራሞች'
      ] : [
        'Training for pediatricians, nurses, lab professionals, and residents',
        'Fellowship and scholarship support',
        'Continuous professional development (CPD) programs'
      ],
      color: 'bg-green-500'
    },
    {
      icon: HeartIcon,
      title: isAmharic ? '3. የቤተሰብ እና የታካሚ ድጋፍ' : '3. Family & Patient Support',
      items: isAmharic ? [
        'የስነ-ልቦና ምክር',
        'የተንከባካቢ ትምህርት',
        'የመድሃኒት እና የምርመራ ድጋፍ (የሚገኝበት)'
      ] : [
        'Psychosocial counseling',
        'Caregiver education',
        'Medication and diagnostic support (where available)'
      ],
      color: 'bg-red-500'
    },
    {
      icon: MegaphoneIcon,
      title: isAmharic ? '4. ጥበቃ እና ግንዛቤ' : '4. Advocacy & Awareness',
      items: isAmharic ? [
        'ለህጻናት ካንሰር ቀደምት የማስጠንቀቂያ ምልክቶች ብሄራዊ ዘመቻዎች',
        'የዓለም ሲክል ሴል ቀን እና የዓለም የህጻናት ካንሰር ቀን ተግባራት',
        'ከሆስፒታሎች፣ መንግስታዊ ያልሆኑ ድርጅቶች እና የመንግስት አካላት ጋር አጋርነት'
      ] : [
        'National campaigns for early warning signs of childhood cancer',
        'World Sickle Cell Day and World Childhood Cancer Day activities',
        'Partnerships with hospitals, NGOs, and government bodies'
      ],
      color: 'bg-yellow-500'
    },
    {
      icon: ChartBarIcon,
      title: isAmharic ? '5. ምርምር እና ፈጠራ' : '5. Research & Innovation',
      items: isAmharic ? [
        'ብሄራዊ መዝገብ ልማት',
        'የትብብር ምርምር ፕሮጀክቶች',
        'በማስረጃ ላይ የተመሰረተ የፖሊሲ ምክሮች'
      ] : [
        'National registry development',
        'Collaborative research projects',
        'Evidence-based policy recommendations'
      ],
      color: 'bg-purple-500'
    }
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Hero Section */}
      <div className="bg-gradient-to-r from-green-600 to-teal-600 text-white py-12 sm:py-16 lg:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h1 className="text-3xl sm:text-4xl lg:text-5xl font-bold mb-4">
            {isAmharic ? 'አገልግሎቶች እና ፕሮግራሞች' : 'Services & Programs'}
          </h1>
          <p className="text-base sm:text-lg lg:text-xl max-w-3xl">
            {isAmharic
              ? 'ESPHO የህጻናት የደም በሽታዎችን እና ካንሰርን እንክብካቤ ለማሻሻል በሀገር አቀፍ ደረጃ ጥረቶችን ይመራል'
              : 'ESPHO leads nationwide efforts to improve the care of pediatric blood disorders and cancers'}
          </p>
        </div>
      </div>

      {/* What We Do */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold text-center mb-8 sm:mb-12">
          {isAmharic ? 'የምናደርገው ምንድን ነው' : 'What We Do'}
        </h2>

        <div className="space-y-8 sm:space-y-12">
          {services.map((service, index) => {
            const Icon = service.icon;
            return (
              <div key={index} className="bg-white rounded-lg shadow-lg p-6 sm:p-8 hover:shadow-xl transition-shadow">
                <div className="flex items-start gap-4 sm:gap-6">
                  <div className={`${service.color} p-3 sm:p-4 rounded-lg flex-shrink-0`}>
                    <Icon className="h-6 w-6 sm:h-8 sm:w-8 text-white" />
                  </div>
                  <div className="flex-1">
                    <h3 className="text-xl sm:text-2xl font-bold mb-3 sm:mb-4 text-gray-900">
                      {service.title}
                    </h3>
                    <ul className="space-y-2 sm:space-y-3">
                      {service.items.map((item, idx) => (
                        <li key={idx} className="flex items-start">
                          <span className="text-green-600 mr-2 mt-1">✓</span>
                          <span className="text-sm sm:text-base text-gray-700">{item}</span>
                        </li>
                      ))}
                    </ul>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      </div>

      {/* Partner Organizations */}
      <div className="bg-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <h2 className="text-2xl sm:text-3xl font-bold text-center mb-8 sm:mb-12">
            {isAmharic ? 'ከእኛ ጋር አጋር ይሁኑ' : 'Partner With Us'}
          </h2>
          <p className="text-base sm:text-lg text-gray-700 text-center max-w-3xl mx-auto mb-8">
            {isAmharic
              ? 'የተሻለ አንድነት። እኛ ከሆስፒታሎች፣ መንግስታዊ ያልሆኑ ድርጅቶች፣ ዩኒቨርሲቲዎች፣ የመንግስት ኤጀንሲዎች እና የግል ዘርፍ ድርጅቶች ጋር እንተባበራለን።'
              : 'We collaborate with hospitals, NGOs, universities, government agencies, and private sector organizations. Partnerships enable us to scale nationwide efforts and deliver life-saving solutions.'}
          </p>
          <div className="text-center">
            <a
              href="/contact"
              className="inline-block bg-green-600 text-white px-6 sm:px-8 py-3 rounded-lg font-semibold hover:bg-green-700 transition-colors text-sm sm:text-base"
            >
              {isAmharic ? 'አሁን አጋር ይሁኑ' : 'Become a Partner'}
            </a>
          </div>
        </div>
      </div>

      {/* Call to Action */}
      <div className="bg-gradient-to-r from-green-600 to-teal-600 text-white py-12 sm:py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h2 className="text-2xl sm:text-3xl lg:text-4xl font-bold mb-4 sm:mb-6">
            {isAmharic ? 'የእኛ ተልእኮ ላይ ይቀላቀሉ' : 'Join Our Mission'}
          </h2>
          <p className="text-base sm:text-lg lg:text-xl mb-6 sm:mb-8 max-w-2xl mx-auto">
            {isAmharic
              ? 'በኢትዮጵያ ውስጥ የህጻናት ካንሰር እንክብካቤን የምንለውጥ የጤና ባለሙያዎች ማህበረሰብ አካል ይሁኑ'
              : 'Become part of a community transforming pediatric cancer care in Ethiopia'}
          </p>
          <a
            href="/get-involved"
            className="inline-block bg-white text-green-600 px-6 sm:px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors text-sm sm:text-base"
          >
            {isAmharic ? 'ይሳተፉ' : 'Get Involved'}
          </a>
        </div>
      </div>
    </div>
  );
};

export default ServicesPage;
