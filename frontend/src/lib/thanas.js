// The thanas and upazilas of every district: [value, Bangla name], in Bangla alphabetical order.
// The value is English for the backend and courier. Upazilas come from
// https://github.com/nuhil/bangladesh-geocode (MIT License, Copyright (c) 2014 Nuhil Mehdy);
// the police thanas of the big cities were added by hand.
export const THANAS = {
  Dhaka: [
    ['Adabor', 'আদাবর'], ['Ashulia', 'আশুলিয়া'], ['Uttarkhan', 'উত্তরখান'], ['Uttara West', 'উত্তরা পশ্চিম'],
    ['Uttara East', 'উত্তরা পূর্ব'], ['Wari', 'ওয়ারী'], ['Kadamtali', 'কদমতলী'], ['Kalabagan', 'কলাবাগান'],
    ['Kafrul', 'কাফরুল'], ['Kamrangirchar', 'কামরাঙ্গীরচর'], ['Keraniganj', 'কেরাণীগঞ্জ'], ['Kotwali', 'কোতোয়ালী'],
    ['Cantonment', 'ক্যান্টনমেন্ট'], ['Khilkhet', 'খিলক্ষেত'], ['Khilgaon', 'খিলগাঁও'], ['Gulshan', 'গুলশান'],
    ['Gendaria', 'গেন্ডারিয়া'], ['Chawkbazar', 'চকবাজার'], ['Demra', 'ডেমরা'], ['Turag', 'তুরাগ'],
    ['Tejgaon', 'তেজগাঁও'], ['Tejgaon Industrial Area', 'তেজগাঁও শিল্পাঞ্চল'], ['Dakshinkhan', 'দক্ষিণখান'], ['Darus Salam', 'দারুস সালাম'],
    ['Dohar', 'দোহার'], ['Dhanmondi', 'ধানমন্ডি'], ['Dhamrai', 'ধামরাই'], ['Nawabganj', 'নবাবগঞ্জ'],
    ['New Market', 'নিউ মার্কেট'], ['Paltan', 'পল্টন'], ['Pallabi', 'পল্লবী'], ['Bangshal', 'বংশাল'],
    ['Banani', 'বনানী'], ['Badda', 'বাড্ডা'], ['Airport', 'বিমানবন্দর'], ['Bhatara', 'ভাটারা'],
    ['Bhashantek', 'ভাষানটেক'], ['Motijheel', 'মতিঝিল'], ['Mirpur', 'মিরপুর'], ['Mugda', 'মুগদা'],
    ['Mohammadpur', 'মোহাম্মদপুর'], ['Jatrabari', 'যাত্রাবাড়ী'], ['Ramna', 'রমনা'], ['Rampura', 'রামপুরা'],
    ['Rupnagar', 'রূপনগর'], ['Lalbagh', 'লালবাগ'], ['Shah Ali', 'শাহ আলী'], ['Shahjahanpur', 'শাহজাহানপুর'],
    ['Shahbagh', 'শাহবাগ'], ['Sher-e-Bangla Nagar', 'শেরেবাংলা নগর'], ['Shyampur', 'শ্যামপুর'], ['Sabujbagh', 'সবুজবাগ'],
    ['Savar', 'সাভার'], ['Sutrapur', 'সূত্রাপুর'], ['Hazaribagh', 'হাজারীবাগ'], ['Hatirjheel', 'হাতিরঝিল'],
  ],
  "Cox's Bazar": [
    ['Eidgaon', 'ঈদগাঁও'], ['Ukhia', 'উখিয়া'], ["Cox's Bazar Sadar", 'কক্সবাজার সদর'], ['Kutubdia', 'কুতুবদিয়া'],
    ['Chakaria', 'চকরিয়া'], ['Teknaf', 'টেকনাফ'], ['Pekua', 'পেকুয়া'], ['Maheshkhali', 'মহেশখালী'],
    ['Ramu', 'রামু'],
  ],
  Kishoreganj: [
    ['Austagram', 'অষ্টগ্রাম'], ['Itna', 'ইটনা'], ['Katiadi', 'কটিয়াদী'], ['Karimganj', 'করিমগঞ্জ'],
    ['Kishoreganj Sadar', 'কিশোরগঞ্জ সদর'], ['Kuliarchar', 'কুলিয়ারচর'], ['Tarail', 'তাড়াইল'], ['Nikli', 'নিকলী'],
    ['Pakundia', 'পাকুন্দিয়া'], ['Bajitpur', 'বাজিতপুর'], ['Bhairab', 'ভৈরব'], ['Mithamain', 'মিঠামইন'],
    ['Hossainpur', 'হোসেনপুর'],
  ],
  Kurigram: [
    ['Ulipur', 'উলিপুর'], ['Kurigram Sadar', 'কুড়িগ্রাম সদর'], ['Rajibpur', 'চর রাজিবপুর'], ['Chilmari', 'চিলমারী'],
    ['Nageshwari', 'নাগেশ্বরী'], ['Phulbari', 'ফুলবাড়ী'], ['Bhurungamari', 'ভুরুঙ্গামারী'], ['Rajarhat', 'রাজারহাট'],
    ['Roumari', 'রৌমারী'],
  ],
  Cumilla: [
    ['Cumilla Adarsha Sadar', 'কুমিল্লা আদর্শ সদর'], ['Cumilla Sadar Dakkhin', 'কুমিল্লা সদর দক্ষিণ'], ['Chandina', 'চান্দিনা'], ['Chauddagram', 'চৌদ্দগ্রাম'],
    ['Titas', 'তিতাস'], ['Daudkandi', 'দাউদকান্দি'], ['Debidwar', 'দেবিদ্বার'], ['Nangalkot', 'নাঙ্গলকোট'],
    ['Barura', 'বরুড়া'], ['Burichang', 'বুড়িচং'], ['Brahmanpara', 'ব্রাহ্মণপাড়া'], ['Manoharganj', 'মনোহরগঞ্জ'],
    ['Muradnagar', 'মুরাদনগর'], ['Meghna', 'মেঘনা'], ['Laksam', 'লাকসাম'], ['Lalmai', 'লালমাই'],
    ['Homna', 'হোমনা'],
  ],
  Kushtia: [
    ['Kumarkhali', 'কুমারখালী'], ['Kushtia Sadar', 'কুষ্টিয়া সদর'], ['Khoksa', 'খোকসা'], ['Daulatpur', 'দৌলতপুর'],
    ['Bheramara', 'ভেড়ামারা'], ['Mirpur', 'মিরপুর'],
  ],
  Khagrachhari: [
    ['Khagrachhari Sadar', 'খাগড়াছড়ি সদর'], ['Guimara', 'গুইমারা'], ['Dighinala', 'দিঘীনালা'], ['Panchhari', 'পানছড়ি'],
    ['Mahalchhari', 'মহালছড়ি'], ['Matiranga', 'মাটিরাঙ্গা'], ['Manikchhari', 'মানিকছড়ি'], ['Ramgarh', 'রামগড়'],
    ['Lakkhichhari', 'লক্ষীছড়ি'],
  ],
  Khulna: [
    ['Aranghata', 'আড়ংঘাটা'], ['Koyra', 'কয়রা'], ['Khan Jahan Ali', 'খান জাহান আলী'], ['Khalishpur', 'খালিশপুর'],
    ['Khulna Sadar', 'খুলনা সদর'], ['Dumuria', 'ডুমুরিয়া'], ['Terokhada', 'তেরখাদা'], ['Dacope', 'দাকোপ'],
    ['Dighalia', 'দিঘলিয়া'], ['Daulatpur', 'দৌলতপুর'], ['Paikgachha', 'পাইকগাছা'], ['Phultala', 'ফুলতলা'],
    ['Batiaghata', 'বটিয়াঘাটা'], ['Rupsa', 'রূপসা'], ['Labanchara', 'লবণচরা'], ['Sonadanga', 'সোনাডাঙ্গা'],
    ['Harintana', 'হরিণটানা'],
  ],
  Gaibandha: [
    ['Gaibandha Sadar', 'গাইবান্ধা সদর'], ['Gobindaganj', 'গোবিন্দগঞ্জ'], ['Palashbari', 'পলাশবাড়ী'], ['Fulchhari', 'ফুলছড়ি'],
    ['Saghata', 'সাঘাটা'], ['Sadullapur', 'সাদুল্লাপুর'], ['Sundarganj', 'সুন্দরগঞ্জ'],
  ],
  Gazipur: [
    ['Kapasia', 'কাপাসিয়া'], ['Kaliakair', 'কালিয়াকৈর'], ['Kaliganj', 'কালীগঞ্জ'], ['Kashimpur', 'কাশিমপুর'],
    ['Konabari', 'কোনাবাড়ী'], ['Gacha', 'গাছা'], ['Gazipur Sadar', 'গাজীপুর সদর'], ['Tongi West', 'টঙ্গী পশ্চিম'],
    ['Tongi East', 'টঙ্গী পূর্ব'], ['Pubail', 'পূবাইল'], ['Basan', 'বাসন'], ['Sreepur', 'শ্রীপুর'],
  ],
  Gopalganj: [
    ['Kashiani', 'কাশিয়ানী'], ['Kotalipara', 'কোটালীপাড়া'], ['Gopalganj Sadar', 'গোপালগঞ্জ সদর'], ['Tungipara', 'টুংগীপাড়া'],
    ['Muksudpur', 'মুকসুদপুর'],
  ],
  Chattogram: [
    ['Akbarshah', 'আকবরশাহ'], ['Anwara', 'আনোয়ারা'], ['EPZ', 'ইপিজেড'], ['Karnaphuli', 'কর্ণফুলী'],
    ['Kotwali', 'কোতোয়ালী'], ['Khulshi', 'খুলশী'], ['Chawkbazar', 'চকবাজার'], ['Chandanaish', 'চন্দনাইশ'],
    ['Chandgaon', 'চান্দগাঁও'], ['Double Mooring', 'ডবলমুরিং'], ['Patiya', 'পটিয়া'], ['Patenga', 'পতেঙ্গা'],
    ['Panchlaish', 'পাঁচলাইশ'], ['Pahartali', 'পাহাড়তলী'], ['Fatikchhari', 'ফটিকছড়ি'], ['Bandar', 'বন্দর'],
    ['Banshkhali', 'বাঁশখালী'], ['Bakalia', 'বাকলিয়া'], ['Bayazid Bostami', 'বায়েজিদ বোস্তামী'], ['Boalkhali', 'বোয়ালখালী'],
    ['Mirsarai', 'মীরসরাই'], ['Raozan', 'রাউজান'], ['Rangunia', 'রাঙ্গুনিয়া'], ['Lohagara', 'লোহাগাড়া'],
    ['Sadarghat', 'সদরঘাট'], ['Sandwip', 'সন্দ্বীপ'], ['Satkania', 'সাতকানিয়া'], ['Sitakunda', 'সীতাকুণ্ড'],
    ['Hathazari', 'হাটহাজারী'], ['Halishahar', 'হালিশহর'],
  ],
  Chandpur: [
    ['Kachua', 'কচুয়া'], ['Chandpur Sadar', 'চাঁদপুর সদর'], ['Faridganj', 'ফরিদগঞ্জ'], ['Matlab Uttar', 'মতলব উত্তর'],
    ['Matlab Dakkhin', 'মতলব দক্ষিণ'], ['Shahrasti', 'শাহরাস্তি'], ['Haimchar', 'হাইমচর'], ['Hajiganj', 'হাজীগঞ্জ'],
  ],
  Chapainawabganj: [
    ['Gomastapur', 'গোমস্তাপুর'], ['Chapainawabganj Sadar', 'চাঁপাইনবাবগঞ্জ সদর'], ['Nachole', 'নাচোল'], ['Bholahat', 'ভোলাহাট'],
    ['Shibganj', 'শিবগঞ্জ'],
  ],
  Chuadanga: [
    ['Alamdanga', 'আলমডাঙ্গা'], ['Chuadanga Sadar', 'চুয়াডাঙ্গা সদর'], ['Jibannagar', 'জীবননগর'], ['Damurhuda', 'দামুড়হুদা'],
  ],
  Joypurhat: [
    ['Akkelpur', 'আক্কেলপুর'], ['Kalai', 'কালাই'], ['Khetlal', 'ক্ষেতলাল'], ['Joypurhat Sadar', 'জয়পুরহাট সদর'],
    ['Panchbibi', 'পাঁচবিবি'],
  ],
  Jamalpur: [
    ['Islampur', 'ইসলামপুর'], ['Jamalpur Sadar', 'জামালপুর সদর'], ['Dewanganj', 'দেওয়ানগঞ্জ'], ['Bakshiganj', 'বকশীগঞ্জ'],
    ['Madarganj', 'মাদারগঞ্জ'], ['Melandaha', 'মেলান্দহ'], ['Sarishabari', 'সরিষাবাড়ী'],
  ],
  Jhalokathi: [
    ['Kanthalia', 'কাঠালিয়া'], ['Jhalokathi Sadar', 'ঝালকাঠি সদর'], ['Nalchhity', 'নলছিটি'], ['Rajapur', 'রাজাপুর'],
  ],
  Jhenaidah: [
    ['Kaliganj', 'কালীগঞ্জ'], ['Kotchandpur', 'কোটচাঁদপুর'], ['Jhenaidah Sadar', 'ঝিনাইদহ সদর'], ['Maheshpur', 'মহেশপুর'],
    ['Shailkupa', 'শৈলকুপা'], ['Harinakundu', 'হরিণাকুন্ডু'],
  ],
  Tangail: [
    ['Kalihati', 'কালিহাতী'], ['Gopalpur', 'গোপালপুর'], ['Ghatail', 'ঘাটাইল'], ['Tangail Sadar', 'টাঙ্গাইল সদর'],
    ['Delduar', 'দেলদুয়ার'], ['Dhanbari', 'ধনবাড়ী'], ['Nagarpur', 'নাগরপুর'], ['Basail', 'বাসাইল'],
    ['Bhuanpur', 'ভুয়াপুর'], ['Madhupur', 'মধুপুর'], ['Mirzapur', 'মির্জাপুর'], ['Sakhipur', 'সখিপুর'],
  ],
  Thakurgaon: [
    ['Thakurgaon Sadar', 'ঠাকুরগাঁও সদর'], ['Pirganj', 'পীরগঞ্জ'], ['Baliadangi', 'বালিয়াডাঙ্গী'], ['Bhulli', 'ভূল্লী'],
    ['Ranishankail', 'রাণীশংকৈল'], ['Ruhia', 'রূহিয়া'], ['Haripur', 'হরিপুর'],
  ],
  Dinajpur: [
    ['Kaharole', 'কাহারোল'], ['Khansama', 'খানসামা'], ['Ghoraghat', 'ঘোড়াঘাট'], ['Chirirbandar', 'চিরিরবন্দর'],
    ['Dinajpur Sadar', 'দিনাজপুর সদর'], ['Nababganj', 'নবাবগঞ্জ'], ['Parbatipur', 'পার্বতীপুর'], ['Fulbari', 'ফুলবাড়ী'],
    ['Birol', 'বিরল'], ['Birampur', 'বিরামপুর'], ['Birganj', 'বীরগঞ্জ'], ['Bochaganj', 'বোচাগঞ্জ'],
    ['Hakimpur', 'হাকিমপুর'],
  ],
  Naogaon: [
    ['Atrai', 'আত্রাই'], ['Dhamoirhat', 'ধামইরহাট'], ['Naogaon Sadar', 'নওগাঁ সদর'], ['Niamatpur', 'নিয়ামতপুর'],
    ['Patnitala', 'পত্নিতলা'], ['Porsha', 'পোরশা'], ['Badalgachhi', 'বদলগাছী'], ['Mahadebpur', 'মহাদেবপুর'],
    ['Manda', 'মান্দা'], ['Raninagar', 'রাণীনগর'], ['Sapahar', 'সাপাহার'],
  ],
  Narail: [
    ['Kalia', 'কালিয়া'], ['Narail Sadar', 'নড়াইল সদর'], ['Lohagara', 'লোহাগড়া'],
  ],
  Narsingdi: [
    ['Narsingdi Sadar', 'নরসিংদী সদর'], ['Palash', 'পলাশ'], ['Belabo', 'বেলাবো'], ['Manohardi', 'মনোহরদী'],
    ['Raipura', 'রায়পুরা'], ['Shibpur', 'শিবপুর'],
  ],
  Natore: [
    ['Gurudaspur', 'গুরুদাসপুর'], ['Naldanga', 'নলডাঙ্গা'], ['Natore Sadar', 'নাটোর সদর'], ['Baraigram', 'বড়াইগ্রাম'],
    ['Bagatipara', 'বাগাতিপাড়া'], ['Lalpur', 'লালপুর'], ['Singra', 'সিংড়া'],
  ],
  Narayanganj: [
    ['Araihazar', 'আড়াইহাজার'], ['Narayanganj Sadar', 'নারায়ণগঞ্জ সদর'], ['Fatullah', 'ফতুল্লা'], ['Bandar', 'বন্দর'],
    ['Rupganj', 'রূপগঞ্জ'], ['Siddhirganj', 'সিদ্ধিরগঞ্জ'], ['Sonargaon', 'সোনারগাঁ'],
  ],
  Nilphamari: [
    ['Kishoreganj', 'কিশোরগঞ্জ'], ['Jaldhaka', 'জলঢাকা'], ['Dimla', 'ডিমলা'], ['Domar', 'ডোমার'],
    ['Nilphamari Sadar', 'নীলফামারী সদর'], ['Saidpur', 'সৈয়দপুর'],
  ],
  Netrokona: [
    ['Atpara', 'আটপাড়া'], ['Kalmakanda', 'কলমাকান্দা'], ['Kendua', 'কেন্দুয়া'], ['Khaliajuri', 'খালিয়াজুরী'],
    ['Durgapur', 'দুর্গাপুর'], ['Netrokona Sadar', 'নেত্রকোনা সদর'], ['Purbadhala', 'পূর্বধলা'], ['Barhatta', 'বারহাট্টা'],
    ['Madan', 'মদন'], ['Mohanganj', 'মোহনগঞ্জ'],
  ],
  Noakhali: [
    ['Kabirhat', 'কবিরহাট'], ['Companiganj', 'কোম্পানীগঞ্জ'], ['Chatkhil', 'চাটখিল'], ['Noakhali Sadar', 'নোয়াখালী সদর'],
    ['Begumganj', 'বেগমগঞ্জ'], ['Subarnachar', 'সুবর্ণচর'], ['Senbag', 'সেনবাগ'], ['Sonaimuri', 'সোনাইমুড়ী'],
    ['Hatiya', 'হাতিয়া'],
  ],
  Panchagarh: [
    ['Atowari', 'আটোয়ারী'], ['Tentulia', 'তেতুলিয়া'], ['Debiganj', 'দেবীগঞ্জ'], ['Panchagarh Sadar', 'পঞ্চগড় সদর'],
    ['Boda', 'বোদা'],
  ],
  Patuakhali: [
    ['Kalapara', 'কলাপাড়া'], ['Galachipa', 'গলাচিপা'], ['Dashmina', 'দশমিনা'], ['Dumki', 'দুমকি'],
    ['Patuakhali Sadar', 'পটুয়াখালী সদর'], ['Bauphal', 'বাউফল'], ['Mirzaganj', 'মির্জাগঞ্জ'], ['Rangabali', 'রাঙ্গাবালী'],
  ],
  Pabna: [
    ['Atgharia', 'আটঘরিয়া'], ['Ishwardi', 'ঈশ্বরদী'], ['Chatmohar', 'চাটমোহর'], ['Pabna Sadar', 'পাবনা সদর'],
    ['Faridpur', 'ফরিদপুর'], ['Bera', 'বেড়া'], ['Bhangura', 'ভাঙ্গুড়া'], ['Santhia', 'সাঁথিয়া'],
    ['Sujanagar', 'সুজানগর'],
  ],
  Pirojpur: [
    ['Indurkani', 'ইন্দুরকানী'], ['Kawkhali', 'কাউখালী'], ['Nazirpur', 'নাজিরপুর'], ['Nesarabad (Swarupkathi)', 'নেছারাবাদ (স্বরূপকাঠি)'],
    ['Pirojpur Sadar', 'পিরোজপুর সদর'], ['Bhandaria', 'ভান্ডারিয়া'], ['Mathbaria', 'মঠবাড়ীয়া'],
  ],
  Faridpur: [
    ['Alfadanga', 'আলফাডাঙ্গা'], ['Char Bhadrasan', 'চরভদ্রাসন'], ['Nagarkanda', 'নগরকান্দা'], ['Faridpur Sadar', 'ফরিদপুর সদর'],
    ['Boalmari', 'বোয়ালমারী'], ['Bhanga', 'ভাঙ্গা'], ['Madhukhali', 'মধুখালী'], ['Sadarpur', 'সদরপুর'],
    ['Saltha', 'সালথা'],
  ],
  Feni: [
    ['Chhagalnaiya', 'ছাগলনাইয়া'], ['Daganbhuiyan', 'দাগনভূঞা'], ['Parashuram', 'পরশুরাম'], ['Fulgazi', 'ফুলগাজী'],
    ['Feni Sadar', 'ফেনী সদর'], ['Sonagazi', 'সোনাগাজী'],
  ],
  Bogura: [
    ['Adamdighi', 'আদমদিঘি'], ['Kahaloo', 'কাহালু'], ['Gabtali', 'গাবতলী'], ['Dupchachia', 'দুপচাঁচিয়া'],
    ['Dhunat', 'ধুনট'], ['Nandigram', 'নন্দিগ্রাম'], ['Bogura Sadar', 'বগুড়া সদর'], ['Shajahanpur', 'শাজাহানপুর'],
    ['Shibganj', 'শিবগঞ্জ'], ['Sherpur', 'শেরপুর'], ['Sariakandi', 'সারিয়াকান্দি'], ['Sonatala', 'সোনাতলা'],
  ],
  Barguna: [
    ['Amtali', 'আমতলী'], ['Taltali', 'তালতলি'], ['Patharghata', 'পাথরঘাটা'], ['Barguna Sadar', 'বরগুনা সদর'],
    ['Bamna', 'বামনা'], ['Betagi', 'বেতাগী'],
  ],
  Barishal: [
    ['Agailjhara', 'আগৈলঝাড়া'], ['Ujirpur', 'উজিরপুর'], ['Kawnia', 'কাউনিয়া'], ['Gaurnadi', 'গৌরনদী'],
    ['Bandar', 'বন্দর'], ['Barishal Sadar (Kotwali)', 'বরিশাল সদর'], ['Bakerganj', 'বাকেরগঞ্জ'], ['Banaripara', 'বানারীপাড়া'],
    ['Babuganj', 'বাবুগঞ্জ'], ['Airport', 'বিমানবন্দর'], ['Muladi', 'মুলাদী'], ['Mehendiganj', 'মেহেন্দিগঞ্জ'],
    ['Hijla', 'হিজলা'],
  ],
  Bagerhat: [
    ['Kachua', 'কচুয়া'], ['Chitalmari', 'চিতলমারী'], ['Fakirhat', 'ফকিরহাট'], ['Bagerhat Sadar', 'বাগেরহাট সদর'],
    ['Mongla', 'মোংলা'], ['Morelganj', 'মোড়েলগঞ্জ'], ['Mollahat', 'মোল্লাহাট'], ['Rampal', 'রামপাল'],
    ['Sharankhola', 'শরণখোলা'],
  ],
  Bandarban: [
    ['Alikadam', 'আলীকদম'], ['Thanchi', 'থানচি'], ['Naikkhongchhari', 'নাইক্ষ্যংছড়ি'], ['Bandarban Sadar', 'বান্দরবান সদর'],
    ['Ruma', 'রুমা'], ['Rowangchhari', 'রোয়াংছড়ি'], ['Lama', 'লামা'],
  ],
  Brahmanbaria: [
    ['Akhaura', 'আখাউড়া'], ['Ashuganj', 'আশুগঞ্জ'], ['Kasba', 'কসবা'], ['Nabinagar', 'নবীনগর'],
    ['Nasirnagar', 'নাসিরনগর'], ['Banchharampur', 'বাঞ্ছারামপুর'], ['Bijoynagar', 'বিজয়নগর'], ['Brahmanbaria Sadar', 'ব্রাহ্মণবাড়িয়া সদর'],
    ['Sarail', 'সরাইল'],
  ],
  Bhola: [
    ['Charfasson', 'চরফ্যাশন'], ['Tazumuddin', 'তজুমদ্দিন'], ['Daulatkhan', 'দৌলতখান'], ['Borhanuddin', 'বোরহানউদ্দিন'],
    ['Bhola Sadar', 'ভোলা সদর'], ['Monpura', 'মনপুরা'], ['Lalmohan', 'লালমোহন'],
  ],
  Mymensingh: [
    ['Ishwarganj', 'ঈশ্বরগঞ্জ'], ['Gafargaon', 'গফরগাঁও'], ['Gouripur', 'গৌরীপুর'], ['Tarakanda', 'তারাকান্দা'],
    ['Trishal', 'ত্রিশাল'], ['Dhobaura', 'ধোবাউড়া'], ['Nandail', 'নান্দাইল'], ['Fulpur', 'ফুলপুর'],
    ['Fulbaria', 'ফুলবাড়ীয়া'], ['Bhaluka', 'ভালুকা'], ['Mymensingh Sadar', 'ময়মনসিংহ সদর'], ['Muktagachha', 'মুক্তাগাছা'],
    ['Haluaghat', 'হালুয়াঘাট'],
  ],
  Magura: [
    ['Mohammadpur', 'মহম্মদপুর'], ['Magura Sadar', 'মাগুরা সদর'], ['Shalikha', 'শালিখা'], ['Sreepur', 'শ্রীপুর'],
  ],
  Madaripur: [
    ['Kalkini', 'কালকিনি'], ['Dasar', 'ডাসার'], ['Madaripur Sadar', 'মাদারীপুর সদর'], ['Rajoir', 'রাজৈর'],
    ['Shibchar', 'শিবচর'],
  ],
  Manikganj: [
    ['Ghior', 'ঘিওর'], ['Daulatpur', 'দৌলতপুর'], ['Manikganj Sadar', 'মানিকগঞ্জ সদর'], ['Shibalay', 'শিবালয়'],
    ['Saturia', 'সাটুরিয়া'], ['Singair', 'সিংগাইর'], ['Harirampur', 'হরিরামপুর'],
  ],
  Munshiganj: [
    ['Gazaria', 'গজারিয়া'], ['Tongibari', 'টংগীবাড়ি'], ['Munshiganj Sadar', 'মুন্সিগঞ্জ সদর'], ['Louhajang', 'লৌহজং'],
    ['Sreenagar', 'শ্রীনগর'], ['Sirajdikhan', 'সিরাজদিখান'],
  ],
  Meherpur: [
    ['Gangni', 'গাংনী'], ['Mujibnagar', 'মুজিবনগর'], ['Meherpur Sadar', 'মেহেরপুর সদর'],
  ],
  Moulvibazar: [
    ['Kamalganj', 'কমলগঞ্জ'], ['Kulaura', 'কুলাউড়া'], ['Juri', 'জুড়ী'], ['Baralekha', 'বড়লেখা'],
    ['Moulvibazar Sadar', 'মৌলভীবাজার সদর'], ['Rajnagar', 'রাজনগর'], ['Sreemangal', 'শ্রীমঙ্গল'],
  ],
  Jashore: [
    ['Abhaynagar', 'অভয়নগর'], ['Keshabpur', 'কেশবপুর'], ['Chaugachha', 'চৌগাছা'], ['Jhikargachha', 'ঝিকরগাছা'],
    ['Bagharpara', 'বাঘারপাড়া'], ['Manirampur', 'মণিরামপুর'], ['Jashore Sadar', 'যশোর সদর'], ['Sharsha', 'শার্শা'],
  ],
  Rangpur: [
    ['Kaunia', 'কাউনিয়া'], ['Kotwali', 'কোতোয়ালী'], ['Gangachara', 'গংগাচড়া'], ['Tajhat', 'তাজহাট'],
    ['Taraganj', 'তারাগঞ্জ'], ['Parshuram', 'পরশুরাম'], ['Pirganj', 'পীরগঞ্জ'], ['Pirgachha', 'পীরগাছা'],
    ['Badarganj', 'বদরগঞ্জ'], ['Mahiganj', 'মাহিগঞ্জ'], ['Mithapukur', 'মিঠাপুকুর'], ['Rangpur Sadar', 'রংপুর সদর'],
    ['Hazirhat', 'হাজীরহাট'], ['Haragach', 'হারাগাছ'],
  ],
  Rangamati: [
    ['Kawkhali', 'কাউখালী'], ['Kaptai', 'কাপ্তাই'], ['Jurachhari', 'জুরাছড়ি'], ['Naniarchar', 'নানিয়ারচর'],
    ['Barkal', 'বরকল'], ['Baghaichhari', 'বাঘাইছড়ি'], ['Belaichhari', 'বিলাইছড়ি'], ['Rangamati Sadar', 'রাঙ্গামাটি সদর'],
    ['Rajasthali', 'রাজস্থলী'], ['Langadu', 'লংগদু'],
  ],
  Rajbari: [
    ['Kalukhali', 'কালুখালী'], ['Goalanda', 'গোয়ালন্দ'], ['Pangsha', 'পাংশা'], ['Baliakandi', 'বালিয়াকান্দি'],
    ['Rajbari Sadar', 'রাজবাড়ী সদর'],
  ],
  Rajshahi: [
    ['Karnahar', 'কর্ণহার'], ['Katakhali', 'কাটাখালী'], ['Kasiadanga', 'কাশিয়াডাঙ্গা'], ['Godagari', 'গোদাগাড়ী'],
    ['Chandrima', 'চন্দ্রিমা'], ['Charghat', 'চারঘাট'], ['Tanore', 'তানোর'], ['Damkura', 'দামকুড়া'],
    ['Durgapur', 'দুর্গাপুর'], ['Paba', 'পবা'], ['Puthia', 'পুঠিয়া'], ['Bagmara', 'বাগমারা'],
    ['Bagha', 'বাঘা'], ['Airport', 'বিমানবন্দর'], ['Belpukur', 'বেলপুকুর'], ['Boalia', 'বোয়ালিয়া'],
    ['Motihar', 'মতিহার'], ['Mohanpur', 'মোহনপুর'], ['Rajpara', 'রাজপাড়া'], ['Shah Makhdum', 'শাহ মখদুম'],
  ],
  Lakshmipur: [
    ['Kamalnagar', 'কমলনগর'], ['Ramganj', 'রামগঞ্জ'], ['Ramgati', 'রামগতি'], ['Raipur', 'রায়পুর'],
    ['Lakshmipur Sadar', 'লক্ষ্মীপুর সদর'],
  ],
  Lalmonirhat: [
    ['Aditmari', 'আদিতমারী'], ['Kaliganj', 'কালীগঞ্জ'], ['Patgram', 'পাটগ্রাম'], ['Lalmonirhat Sadar', 'লালমনিরহাট সদর'],
    ['Hatibandha', 'হাতীবান্ধা'],
  ],
  Shariatpur: [
    ['Gosairhat', 'গোসাইরহাট'], ['Zajira', 'জাজিরা'], ['Damudya', 'ডামুড্যা'], ['Naria', 'নড়িয়া'],
    ['Bhedarganj', 'ভেদরগঞ্জ'], ['Shariatpur Sadar', 'শরীয়তপুর সদর'],
  ],
  Sherpur: [
    ['Jhenaigati', 'ঝিনাইগাতী'], ['Nakla', 'নকলা'], ['Nalitabari', 'নালিতাবাড়ী'], ['Sherpur Sadar', 'শেরপুর সদর'],
    ['Sreebardi', 'শ্রীবরদী'],
  ],
  Satkhira: [
    ['Ashashuni', 'আশাশুনি'], ['Kalaroa', 'কলারোয়া'], ['Kaliganj', 'কালিগঞ্জ'], ['Tala', 'তালা'],
    ['Debhata', 'দেবহাটা'], ['Shyamnagar', 'শ্যামনগর'], ['Satkhira Sadar', 'সাতক্ষীরা সদর'],
  ],
  Sirajganj: [
    ['Ullapara', 'উল্লাপাড়া'], ['Kazipur', 'কাজীপুর'], ['Kamarkhanda', 'কামারখন্দ'], ['Chouhali', 'চৌহালি'],
    ['Tarash', 'তাড়াশ'], ['Belkuchi', 'বেলকুচি'], ['Rayganj', 'রায়গঞ্জ'], ['Shahjadpur', 'শাহজাদপুর'],
    ['Sirajganj Sadar', 'সিরাজগঞ্জ সদর'],
  ],
  Sylhet: [
    ['Osmaninagar', 'ওসমানী নগর'], ['Kanaighat', 'কানাইঘাট'], ['Kotwali', 'কোতোয়ালী'], ['Companiganj', 'কোম্পানীগঞ্জ'],
    ['Gowainghat', 'গোয়াইনঘাট'], ['Golapganj', 'গোলাপগঞ্জ'], ['Zakiganj', 'জকিগঞ্জ'], ['Jalalabad', 'জালালাবাদ'],
    ['Jaintapur', 'জৈন্তাপুর'], ['Dakkhin Surma', 'দক্ষিণ সুরমা'], ['Fenchuganj', 'ফেঞ্চুগঞ্জ'], ['Balaganj', 'বালাগঞ্জ'],
    ['Airport', 'বিমানবন্দর'], ['Beanibazar', 'বিয়ানীবাজার'], ['Bishwanath', 'বিশ্বনাথ'], ['Moglabazar', 'মোগলাবাজার'],
    ['Shah Paran', 'শাহপরাণ'], ['Sylhet Sadar', 'সিলেট সদর'],
  ],
  Sunamganj: [
    ['Chhatak', 'ছাতক'], ['Jagannathpur', 'জগন্নাথপুর'], ['Jamalganj', 'জামালগঞ্জ'], ['Tahirpur', 'তাহিরপুর'],
    ['Derai', 'দিরাই'], ['Dowarabazar', 'দোয়ারাবাজার'], ['Dharmapasha', 'ধর্মপাশা'], ['Bishwambharpur', 'বিশ্বম্ভরপুর'],
    ['Madhyanagar', 'মধ্যনগর'], ['Shantiganj', 'শান্তিগঞ্জ'], ['Shalla', 'শাল্লা'], ['Sunamganj Sadar', 'সুনামগঞ্জ সদর'],
  ],
  Habiganj: [
    ['Ajmiriganj', 'আজমিরীগঞ্জ'], ['Chunarughat', 'চুনারুঘাট'], ['Nabiganj', 'নবীগঞ্জ'], ['Baniachong', 'বানিয়াচং'],
    ['Bahubal', 'বাহুবল'], ['Madhabpur', 'মাধবপুর'], ['Lakhai', 'লাখাই'], ['Shayestaganj', 'শায়েস্তাগঞ্জ'],
    ['Habiganj Sadar', 'হবিগঞ্জ সদর'],
  ],
}

/** Dhaka district, but outside the city, so delivery costs more. The backend has the same list (OrderService::SUBURBS). */
export const SUBURBS = ['Savar', 'Ashulia', 'Keraniganj', 'Dhamrai', 'Dohar', 'Nawabganj']

const plain = (text) => text.normalize('NFC').toLowerCase().replace(/\s+/g, '')

/** The listed value for an address saved before there was a list, ignoring capitals and spaces; '' (choose again) when it is not there. */
export function findThana(district, name) {
  const wanted = plain(name ?? '')
  return THANAS[district]?.find((names) => names.some((n) => plain(n) === wanted))?.[0] ?? ''
}
