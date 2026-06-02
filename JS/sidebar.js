// sidebar.js - shared behaviour for sidebar across all pages

const siteLanguageKey = 'numismatic-language';
const siteTranslations = {
    en: {
        nav: { home: 'Home', about: 'About', coins: 'All Coins', gallery: 'Gallery', favorites: 'Favorites', research: 'Research', contact: 'Contact' },
        actions: { login: 'Login', register: 'Register', logout: 'Logout' },
        switcher: { label: 'Language', english: 'English', hindi: 'Hindi', marathi: 'Marathi' },
        popup: { loginFirst: 'Please login first', success: 'Success' },
        home: {
            heroTitle: 'Discover the Stories Behind Every Coin',
            heroLead: 'Explore rare collections, unlock historic insights and track live numismatic highlights with our interactive archive.',
            exploreCollections: 'Explore Collections',
            browseAllCoins: 'Browse All Coins',
            liveTime: 'Live Time:',
            date: 'Date:',
            status: 'Welcome,',
            memberActive: 'Member Active',
            guestMode: 'Guest Mode',
            featuredTitle: 'Featured Coin Spotlight',
            featuredLead: 'Live rotating coin cards powered by your collection datasets and historical metadata.',
            aiTitle: 'AI Research Assistant',
            aiLead: 'Ask in natural language and get smart summaries, quick recommendations and valuation hints.',
            askCoinAi: 'Ask Coin AI',
            aiQueryPlaceholder: 'Example: best ancient gold coins for beginners with strong historical value',
            generateInsight: 'Generate Insight',
            aiTypeHint: 'Click any result chip to open related database info in popup.',
            identifyTitle: 'AI Coin Identifier',
            uploadCoinImage: 'Upload Coin Image',
            identifyHint: 'Optional Hint',
            identifyHintPlaceholder: 'Example: obverse has lion symbol, old script looks Persian, silver tone',
            identifyNow: 'Identify Coin',
            identifyPlaceholder: 'Upload a coin image and add hints to get likely matches.',
            identifyNeedInput: 'Please upload an image or add identification hints.',
            identifyLoading: 'Identifying coin...',
            identifyNoResult: 'No confident identification found.',
            identifyError: 'Could not identify coin right now. Try adding better hint words.',
            estimatorTitle: 'AI Value Estimator',
            material: 'Material',
            condition: 'Condition',
            age: 'Age (Years)',
            rarity: 'Rarity (1-10)',
            estimateRange: 'Estimate Collector Range',
            fastLanesTitle: 'Fast Action Lanes',
            exploreInventory: 'Explore Inventory',
            myFavorites: 'My Favorites',
            researchArchive: 'Research Archive',
            galleryMode: 'Gallery Mode',
            contactTeam: 'Contact Team',
            projectStory: 'Project Story',
            collectionsTitle: 'Explore Collections',
            collectionsLead: 'Pick a category below to instantly explore curated coins, and unlock deep details with a single click. Try searching to filter categories fast.',
            searchCategories: 'Search categories (e.g. Asian, Ancient, European)',
            compareTitle: 'Coin Compare Lab',
            compareLead: 'Select any two coins and get instant side-by-side analysis.',
            compareNow: 'Compare Now',
            comparisonOutput: 'Comparison output will appear here.',
            enterQuery: 'Please enter a query for AI assistant.',
            loadingRelatedInfo: 'Loading related information from database...',
            aiSummary: 'AI Summary for',
            avgHistoricalScore: 'Avg historical score',
            confidence: 'Confidence',
            selectTwoValidCoins: 'Select two valid coins to compare.',
            aiAnswerPlaceholder: 'Type your query and click Generate Insight.',
            valuationPlaceholder: 'Fill inputs to estimate price range and confidence score.',
        },
        coins: {
            pageTitle: 'Explore All Coins',
            lead: 'Browse through curated coin categories and use smart filters to find the exact coin profile faster.',
            searchPlaceholder: 'Search by name, period, origin, material, year',
            sortNameAsc: 'Sort: Name A-Z',
            sortNameDesc: 'Sort: Name Z-A',
            sortPeriodAsc: 'Sort: Period A-Z',
            sortPeriodDesc: 'Sort: Period Z-A',
            favoritesOnly: 'Favorites Only',
            reset: 'Reset',
            quickFilters: 'Quick Filters:',
            advancedTitle: 'Advanced Search',
            advancedLead: 'Filter by year, country and metal.',
            showAdvanced: 'Show Filters',
            hideAdvanced: 'Hide Filters',
            year: 'Year',
            yearPlaceholder: 'e.g. 1817, 510 BC',
            country: 'Country',
            mint: 'Mint',
            denomination: 'Denomination',
            metal: 'Metal',
            grade: 'Grade',
            rarity: 'Rarity',
            minValue: 'Min Value',
            maxValue: 'Max Value',
            applyFilters: 'Apply Filters',
            resetFilters: 'Reset Advanced',
            all: 'All',
            allCountries: 'All Countries',
            allMints: 'All Mints',
            allDenominations: 'All Denominations',
            allMetals: 'All Metals',
            allGrades: 'All Grades',
            allRarities: 'All Rarities',
            noCoinsFound: 'No coins found for current filters.',
            loading: 'Loading',
            loadingCategories: 'Loading categories',
            categoryLoadError: 'Unable to load category data right now.',
            coinLoadError: 'Unable to load coin data right now.',
            previous: 'Previous',
            next: 'Next',
            pageOf: 'Page',
            of: 'of',
            categorySuffix: 'Coins',
            communityTitle: 'Ratings & Discussion',
            loadingCommunity: 'Loading ratings and comments...',
            communityUnavailable: 'Community discussion is unavailable right now.',
            downloadImage: 'Download Image',
            downloadPdf: 'Download PDF',
            noImageDownload: 'No downloadable image available.',
            imageDownloadStarted: 'Image download started.',
            averageRating: 'Average Rating',
            ratings: 'Ratings',
            comments: 'Comments',
            rating: 'Rating',
            selectRating: 'Select rating',
            name: 'Name',
            comment: 'Comment',
            commentPlaceholder: 'Share your observation or identification tip.',
            postComment: 'Post Comment',
            clearReply: 'Clear Reply',
            noDiscussionYet: 'No discussion yet. Be the first to rate this coin.',
            reply: 'Reply',
            loginToComment: 'Login to add a rating or comment.',
            noRating: 'No rating',
            addRatingOrComment: 'Add a rating or comment first.',
            discussionSaved: 'Discussion saved.',
            discussionFailed: 'Unable to save discussion right now.',
            originLabel: 'Origin',
            yearLabel: 'Year',
            estimatedValue: 'Estimated Value',
            insightsTitle: 'Catalog Insights',
            insightsLead: 'Country-wise, era-wise, metal-wise, mint-wise and rarity-wise breakdown.',
            loadingInsights: 'Loading insights...',
            insightsUnavailable: 'Insights unavailable right now.',
            catalogSummary: 'Catalog Summary',
            totalRecords: 'Total Records',
            countries: 'Countries',
            eras: 'Eras',
            metals: 'Metals',
            mints: 'Mints',
            rarities: 'Rarities',
            countryWise: 'Country-wise',
            eraWise: 'Era-wise',
            metalWise: 'Metal-wise',
            mintWise: 'Mint-wise',
            rarityWise: 'Rarity-wise',
        },
    },
    hi: {
        nav: { home: 'होम', about: 'परिचय', coins: 'सभी सिक्के', gallery: 'गैलरी', favorites: 'पसंदीदा', research: 'अनुसंधान', contact: 'संपर्क' },
        actions: { login: 'लॉगिन', register: 'रजिस्टर', logout: 'लॉगआउट' },
        switcher: { label: 'भाषा', english: 'अंग्रेज़ी', hindi: 'हिंदी', marathi: 'मराठी' },
        popup: { loginFirst: 'पहले लॉगिन करें', success: 'सफलता' },
        home: {
            heroTitle: 'हर सिक्के के पीछे की कहानी जानें',
            heroLead: 'दुर्लभ संग्रह देखें, ऐतिहासिक जानकारी खोलें और लाइव नुमिस्मैटिक हाइलाइट्स को हमारे इंटरैक्टिव आर्काइव से ट्रैक करें।',
            exploreCollections: 'संग्रह देखें',
            browseAllCoins: 'सभी सिक्के देखें',
            liveTime: 'समय:',
            date: 'तारीख:',
            status: 'स्वागत,',
            memberActive: 'सदस्य सक्रिय',
            guestMode: 'अतिथि मोड',
            featuredTitle: 'फीचर्ड सिक्का',
            featuredLead: 'आपके संग्रह और ऐतिहासिक मेटाडेटा पर आधारित लाइव बदलते सिक्के।',
            aiTitle: 'AI रिसर्च असिस्टेंट',
            aiLead: 'प्राकृतिक भाषा में पूछें और स्मार्ट सारांश, सुझाव और मूल्य अनुमान पाएं।',
            askCoinAi: 'Coin AI से पूछें',
            aiQueryPlaceholder: 'उदाहरण: शुरुआती लोगों के लिए सबसे अच्छे प्राचीन सोने के सिक्के',
            generateInsight: 'इनसाइट बनाएं',
            aiTypeHint: 'किसी भी परिणाम पर क्लिक करके संबंधित जानकारी खोलें।',
            identifyTitle: 'AI कॉइन आइडेंटिफायर',
            uploadCoinImage: 'कॉइन इमेज अपलोड करें',
            identifyHint: 'वैकल्पिक संकेत',
            identifyHintPlaceholder: 'उदाहरण: ऊपर शेर का चिन्ह है, लिपि फारसी जैसी है, चांदी जैसा रंग',
            identifyNow: 'कॉइन पहचानें',
            identifyPlaceholder: 'कॉइन इमेज अपलोड करें और संकेत लिखें, ताकि संभावित मैच मिल सकें।',
            identifyNeedInput: 'कृपया इमेज अपलोड करें या पहचान संकेत लिखें।',
            identifyLoading: 'कॉइन पहचान हो रही है...',
            identifyNoResult: 'कोई भरोसेमंद पहचान नहीं मिली।',
            identifyError: 'अभी कॉइन पहचान नहीं हो सकी। बेहतर संकेत शब्द जोड़ें।',
            estimatorTitle: 'AI वैल्यू अनुमानक',
            material: 'धातु',
            condition: 'स्थिति',
            age: 'आयु (वर्ष)',
            rarity: 'दुर्लभता (1-10)',
            estimateRange: 'संग्रह मूल्य सीमा',
            fastLanesTitle: 'तेज़ लिंक',
            exploreInventory: 'इन्वेंटरी देखें',
            myFavorites: 'मेरे पसंदीदा',
            researchArchive: 'रिसर्च आर्काइव',
            galleryMode: 'गैलरी मोड',
            contactTeam: 'संपर्क करें',
            projectStory: 'प्रोजेक्ट कहानी',
            collectionsTitle: 'संग्रह देखें',
            collectionsLead: 'नीचे से कोई श्रेणी चुनें और एक क्लिक में विस्तार से देखें।',
            searchCategories: 'श्रेणियां खोजें (जैसे Asian, Ancient, European)',
            compareTitle: 'सिक्का तुलना लैब',
            compareLead: 'दो सिक्के चुनें और तुरंत तुलना देखें।',
            compareNow: 'तुलना करें',
            comparisonOutput: 'तुलना का परिणाम यहां दिखेगा।',
            enterQuery: 'AI सहायक के लिए कृपया प्रश्न दर्ज करें।',
            loadingRelatedInfo: 'डेटाबेस से संबंधित जानकारी लोड हो रही है...',
            aiSummary: 'AI सारांश',
            avgHistoricalScore: 'औसत ऐतिहासिक स्कोर',
            confidence: 'विश्वास',
            selectTwoValidCoins: 'दो मान्य सिक्के चुनें।',
            aiAnswerPlaceholder: 'अपना प्रश्न लिखें और इनसाइट बनाएं।',
            valuationPlaceholder: 'मूल्य सीमा और विश्वास स्कोर के लिए इनपुट भरें।',
        },
        coins: {
            pageTitle: 'सभी सिक्के देखें',
            lead: 'संग्रहीत श्रेणियों में ब्राउज़ करें और स्मार्ट फ़िल्टर से सही सिक्का खोजें।',
            searchPlaceholder: 'नाम, काल, मूल, धातु, वर्ष से खोजें',
            sortNameAsc: 'क्रम: नाम A-Z',
            sortNameDesc: 'क्रम: नाम Z-A',
            sortPeriodAsc: 'क्रम: काल A-Z',
            sortPeriodDesc: 'क्रम: काल Z-A',
            favoritesOnly: 'केवल पसंदीदा',
            reset: 'रीसेट',
            quickFilters: 'त्वरित फ़िल्टर:',
            advancedTitle: 'उन्नत खोज',
            advancedLead: 'वर्ष, देश और धातु से फ़िल्टर करें।',
            showAdvanced: 'फ़िल्टर दिखाएं',
            hideAdvanced: 'फ़िल्टर छिपाएं',
            year: 'वर्ष',
            yearPlaceholder: 'जैसे 1817, 510 BC',
            country: 'देश',
            mint: 'मिंट',
            denomination: 'मूल्यवर्ग',
            metal: 'धातु',
            grade: 'ग्रेड',
            rarity: 'दुर्लभता',
            minValue: 'न्यूनतम मूल्य',
            maxValue: 'अधिकतम मूल्य',
            applyFilters: 'फ़िल्टर लागू करें',
            resetFilters: 'उन्नत रीसेट',
            all: 'सभी',
            allCountries: 'सभी देश',
            allMints: 'सभी मिंट',
            allDenominations: 'सभी मूल्यवर्ग',
            allMetals: 'सभी धातुएं',
            allGrades: 'सभी ग्रेड',
            allRarities: 'सभी दुर्लभताएं',
            noCoinsFound: 'इन फ़िल्टर के लिए कोई सिक्का नहीं मिला।',
            loading: 'लोड हो रहा है',
            loadingCategories: 'श्रेणियां लोड हो रही हैं',
            categoryLoadError: 'अभी श्रेणी डेटा लोड नहीं हो सका।',
            coinLoadError: 'अभी सिक्का डेटा लोड नहीं हो सका।',
            previous: 'पिछला',
            next: 'अगला',
            pageOf: 'पेज',
            of: 'में से',
            categorySuffix: 'सिक्के',
            communityTitle: 'रेटिंग और चर्चा',
            loadingCommunity: 'रेटिंग और टिप्पणियां लोड हो रही हैं...',
            communityUnavailable: 'सामुदायिक चर्चा अभी उपलब्ध नहीं है।',
            downloadImage: 'छवि डाउनलोड करें',
            downloadPdf: 'PDF डाउनलोड करें',
            noImageDownload: 'डाउनलोड करने योग्य छवि उपलब्ध नहीं है।',
            imageDownloadStarted: 'छवि डाउनलोड शुरू हो गया।',
            averageRating: 'औसत रेटिंग',
            ratings: 'रेटिंग',
            comments: 'टिप्पणियां',
            rating: 'रेटिंग',
            selectRating: 'रेटिंग चुनें',
            name: 'नाम',
            comment: 'टिप्पणी',
            commentPlaceholder: 'अपना अनुभव या पहचान सुझाव साझा करें।',
            postComment: 'टिप्पणी पोस्ट करें',
            clearReply: 'जवाब हटाएं',
            noDiscussionYet: 'अभी कोई चर्चा नहीं है। सबसे पहले रेट करें।',
            reply: 'जवाब दें',
            loginToComment: 'रेटिंग या टिप्पणी जोड़ने के लिए लॉगिन करें।',
            noRating: 'रेटिंग नहीं',
            addRatingOrComment: 'पहले रेटिंग या टिप्पणी जोड़ें।',
            discussionSaved: 'चर्चा सहेजी गई।',
            discussionFailed: 'अभी चर्चा सहेजी नहीं जा सकी।',
            originLabel: 'मूल',
            yearLabel: 'वर्ष',
            estimatedValue: 'अनुमानित मूल्य',
            insightsTitle: 'कैटलॉग इनसाइट्स',
            insightsLead: 'देश-वार, काल-वार, धातु-वार, मिंट-वार और दुर्लभता-वार विभाजन।',
            loadingInsights: 'इनसाइट्स लोड हो रहे हैं...',
            insightsUnavailable: 'इनसाइट्स अभी उपलब्ध नहीं हैं।',
            catalogSummary: 'कैटलॉग सारांश',
            totalRecords: 'कुल रिकॉर्ड',
            countries: 'देश',
            eras: 'काल',
            metals: 'धातुएं',
            mints: 'मिंट',
            rarities: 'दुर्लभताएं',
            countryWise: 'देश-वार',
            eraWise: 'काल-वार',
            metalWise: 'धातु-वार',
            mintWise: 'मिंट-वार',
            rarityWise: 'दुर्लभता-वार',
        },
    },
    mr: {
        nav: { home: 'मुख्यपृष्ठ', about: 'माहिती', coins: 'सर्व नाणी', gallery: 'गॅलरी', favorites: 'आवडती', research: 'संशोधन', contact: 'संपर्क' },
        actions: { login: 'लॉगिन', register: 'नोंदणी', logout: 'लॉगआउट' },
        switcher: { label: 'भाषा', english: 'इंग्रजी', hindi: 'हिंदी', marathi: 'मराठी' },
        popup: { loginFirst: 'कृपया आधी लॉगिन करा', success: 'यशस्वी' },
        home: {
            heroTitle: 'प्रत्येक नाण्यामागची कहाणी शोधा',
            heroLead: 'दुर्मिळ संग्रह पहा, ऐतिहासिक माहिती उघडा आणि लाइव्ह नुमिस्मॅटिक हायलाइट्स ट्रॅक करा.',
            exploreCollections: 'संग्रह पहा',
            browseAllCoins: 'सर्व नाणी पहा',
            liveTime: 'वेळ:',
            date: 'दिनांक:',
            status: 'स्वागत,',
            memberActive: 'सदस्य सक्रिय',
            guestMode: 'अतिथी मोड',
            featuredTitle: 'फीचर्ड नाणे',
            featuredLead: 'तुमच्या संग्रहावर आधारित फिरती नाणी आणि ऐतिहासिक मेटाडेटा.',
            aiTitle: 'AI संशोधन सहाय्यक',
            aiLead: 'नैसर्गिक भाषेत विचारा आणि स्मार्ट सारांश, सूचना आणि मूल्य अंदाज मिळवा.',
            askCoinAi: 'Coin AI ला विचारा',
            aiQueryPlaceholder: 'उदाहरण: नवशिक्यांसाठी उत्तम प्राचीन सोन्याची नाणी',
            generateInsight: 'इनसाइट तयार करा',
            aiTypeHint: 'कोणत्याही चिपवर क्लिक करून माहिती उघडा.',
            identifyTitle: 'AI नाणे ओळखकर्ता',
            uploadCoinImage: 'नाण्याची प्रतिमा अपलोड करा',
            identifyHint: 'ऐच्छिक संकेत',
            identifyHintPlaceholder: 'उदा.: पुढील बाजूस सिंहाचे चिन्ह, लिपी फारसीसारखी, चांदीचा टोन',
            identifyNow: 'नाणे ओळखा',
            identifyPlaceholder: 'नाण्याची प्रतिमा अपलोड करा आणि संकेत द्या; संभाव्य जुळण्या मिळवा.',
            identifyNeedInput: 'कृपया प्रतिमा अपलोड करा किंवा ओळख संकेत द्या.',
            identifyLoading: 'नाणे ओळखले जात आहे...',
            identifyNoResult: 'विश्वसनीय ओळख मिळाली नाही.',
            identifyError: 'सध्या नाणे ओळखता आले नाही. अधिक स्पष्ट संकेत द्या.',
            estimatorTitle: 'AI मूल्य अंदाजक',
            material: 'धातू',
            condition: 'स्थिती',
            age: 'वय (वर्षे)',
            rarity: 'दुर्मिळता (1-10)',
            estimateRange: 'संग्रह मूल्य श्रेणी',
            fastLanesTitle: 'झटपट दुवे',
            exploreInventory: 'इन्व्हेंटरी पहा',
            myFavorites: 'माझी आवडती',
            researchArchive: 'संशोधन संग्रह',
            galleryMode: 'गॅलरी मोड',
            contactTeam: 'संपर्क करा',
            projectStory: 'प्रकल्प कथा',
            collectionsTitle: 'संग्रह शोधा',
            collectionsLead: 'खालील श्रेणी निवडा आणि एका क्लिकमध्ये तपशील पहा.',
            searchCategories: 'श्रेण्या शोधा (उदा. Asian, Ancient, European)',
            compareTitle: 'नाणे तुलना प्रयोगशाळा',
            compareLead: 'दोन नाणी निवडा आणि लगेच तुलना करा.',
            compareNow: 'तुलना करा',
            comparisonOutput: 'तुलनेचा निकाल इथे दिसेल.',
            enterQuery: 'AI सहाय्यासाठी कृपया प्रश्न लिहा.',
            loadingRelatedInfo: 'डेटाबेसमधून संबंधित माहिती लोड होत आहे...',
            aiSummary: 'AI सारांश',
            avgHistoricalScore: 'सरासरी ऐतिहासिक स्कोर',
            confidence: 'विश्वास',
            selectTwoValidCoins: 'दोन वैध नाणी निवडा.',
            aiAnswerPlaceholder: 'तुमचा प्रश्न लिहा आणि इनसाइट तयार करा.',
            valuationPlaceholder: 'किंमत श्रेणी आणि विश्वास स्कोरसाठी इनपुट भरा.',
        },
        coins: {
            pageTitle: 'सर्व नाणी पहा',
            lead: 'संकलित श्रेणींमधून शोधा आणि स्मार्ट फिल्टर वापरा.',
            searchPlaceholder: 'नाव, कालावधी, मूळ, धातू, वर्षाने शोधा',
            sortNameAsc: 'क्रम: नाव A-Z',
            sortNameDesc: 'क्रम: नाव Z-A',
            sortPeriodAsc: 'क्रम: कालावधी A-Z',
            sortPeriodDesc: 'क्रम: कालावधी Z-A',
            favoritesOnly: 'फक्त आवडती',
            reset: 'रीसेट',
            quickFilters: 'झटपट फिल्टर्स:',
            advancedTitle: 'उन्नत शोध',
            advancedLead: 'वर्ष, देश आणि धातूनुसार फिल्टर करा.',
            showAdvanced: 'फिल्टर्स दाखवा',
            hideAdvanced: 'फिल्टर्स लपवा',
            year: 'वर्ष',
            yearPlaceholder: 'उदा. 1817, 510 BC',
            country: 'देश',
            mint: 'मिंट',
            denomination: 'मूल्यवर्ग',
            metal: 'धातू',
            grade: 'ग्रेड',
            rarity: 'दुर्मिळता',
            minValue: 'किमान मूल्य',
            maxValue: 'कमाल मूल्य',
            applyFilters: 'फिल्टर्स लागू करा',
            resetFilters: 'उन्नत रीसेट',
            all: 'सर्व',
            allCountries: 'सर्व देश',
            allMints: 'सर्व मिंट',
            allDenominations: 'सर्व मूल्यवर्ग',
            allMetals: 'सर्व धातू',
            allGrades: 'सर्व ग्रेड',
            allRarities: 'सर्व दुर्मिळता',
            noCoinsFound: 'या फिल्टर्ससाठी कोणतेही नाणे सापडले नाही.',
            loading: 'लोड होत आहे',
            loadingCategories: 'श्रेणी लोड होत आहेत',
            categoryLoadError: 'सध्या श्रेणी डेटा लोड झाला नाही.',
            coinLoadError: 'सध्या नाण्यांचा डेटा लोड झाला नाही.',
            previous: 'मागील',
            next: 'पुढील',
            pageOf: 'पान',
            of: 'पैकी',
            categorySuffix: 'नाणी',
            communityTitle: 'रेटिंग आणि चर्चा',
            loadingCommunity: 'रेटिंग आणि टिप्पण्या लोड होत आहेत...',
            communityUnavailable: 'सामुदायिक चर्चा सध्या उपलब्ध नाही.',
            downloadImage: 'प्रतिमा डाउनलोड करा',
            downloadPdf: 'PDF डाउनलोड करा',
            noImageDownload: 'डाउनलोड करण्यासाठी प्रतिमा उपलब्ध नाही.',
            imageDownloadStarted: 'प्रतिमा डाउनलोड सुरू झाले.',
            averageRating: 'सरासरी रेटिंग',
            ratings: 'रेटिंग',
            comments: 'टिप्पण्या',
            rating: 'रेटिंग',
            selectRating: 'रेटिंग निवडा',
            name: 'नाव',
            comment: 'टिप्पणी',
            commentPlaceholder: 'तुमचा निरीक्षण किंवा ओळख सल्ला शेअर करा.',
            postComment: 'टिप्पणी पोस्ट करा',
            clearReply: 'उत्तर साफ करा',
            noDiscussionYet: 'अजून चर्चा नाही. पहिले रेट करा.',
            reply: 'उत्तर द्या',
            loginToComment: 'रेटिंग किंवा टिप्पणी देण्यासाठी लॉगिन करा.',
            noRating: 'रेटिंग नाही',
            addRatingOrComment: 'आधी रेटिंग किंवा टिप्पणी जोडा.',
            discussionSaved: 'चर्चा जतन केली.',
            discussionFailed: 'चर्चा सध्या जतन करता आली नाही.',
            originLabel: 'मूळ',
            yearLabel: 'वर्ष',
            estimatedValue: 'अंदाजित मूल्य',
            insightsTitle: 'कॅटलॉग इनसाइट्स',
            insightsLead: 'देशनिहाय, कालखंडनिहाय, धातूनिहाय, मिंटनिहाय आणि दुर्मिळतानिहाय विभागणी.',
            loadingInsights: 'इनसाइट्स लोड होत आहेत...',
            insightsUnavailable: 'इनसाइट्स सध्या उपलब्ध नाहीत.',
            catalogSummary: 'कॅटलॉग सारांश',
            totalRecords: 'एकूण नोंदी',
            countries: 'देश',
            eras: 'कालखंड',
            metals: 'धातू',
            mints: 'मिंट्स',
            rarities: 'दुर्मिळता',
            countryWise: 'देशनिहाय',
            eraWise: 'कालखंडनिहाय',
            metalWise: 'धातूनिहाय',
            mintWise: 'मिंटनिहाय',
            rarityWise: 'दुर्मिळतानिहाय',
        },
    },
};

function siteGetLanguage() {
    const saved = localStorage.getItem(siteLanguageKey);
    return ['en', 'hi', 'mr'].includes(saved) ? saved : 'en';
}

function siteSetLanguage(lang) {
    const next = ['en', 'hi', 'mr'].includes(lang) ? lang : 'en';
    localStorage.setItem(siteLanguageKey, next);
    document.documentElement.lang = next;
    document.documentElement.setAttribute('data-site-lang', next);
    window.dispatchEvent(new CustomEvent('site-language-change', { detail: { lang: next } }));
    siteApplyLanguage();
}

function siteT(key, fallback = '') {
    const lang = siteGetLanguage();
    const parts = String(key || '').split('.');
    let value = siteTranslations[lang];

    for (const part of parts) {
        if (!value || typeof value !== 'object') {
            value = null;
            break;
        }
        value = value[part];
    }

    if (typeof value === 'string' && value !== '') {
        return value;
    }

    value = siteTranslations.en;
    for (const part of parts) {
        if (!value || typeof value !== 'object') {
            value = null;
            break;
        }
        value = value[part];
    }

    if (typeof value === 'string' && value !== '') {
        return value;
    }

    return fallback;
}

function siteTranslateNav() {
    const hrefMap = {
        'home.php': 'nav.home',
        'about.php': 'nav.about',
        'coins_all.php': 'nav.coins',
        'gallery.php': 'nav.gallery',
        'favorites.php': 'nav.favorites',
        'research.php': 'nav.research',
        'contact.php': 'nav.contact',
        'login.php': 'actions.login',
        'register.php': 'actions.register',
        'logout.php': 'actions.logout',
    };

    document.querySelectorAll('.desktop-nav a, .mobile-nav a').forEach((link) => {
        const href = String(link.getAttribute('href') || '').split('?')[0].split('#')[0];
        const key = hrefMap[href];
        if (key) {
            link.textContent = siteT(key, link.textContent);
        }
    });
}

function siteTranslateDeclaredNodes() {
    document.querySelectorAll('[data-i18n]').forEach((node) => {
        const key = node.getAttribute('data-i18n');
        if (key) {
            node.textContent = siteT(key, node.textContent);
        }
    });

    document.querySelectorAll('[data-i18n-placeholder]').forEach((node) => {
        const key = node.getAttribute('data-i18n-placeholder');
        if (key) {
            node.setAttribute('placeholder', siteT(key, node.getAttribute('placeholder') || ''));
        }
    });

    document.querySelectorAll('[data-i18n-title]').forEach((node) => {
        const key = node.getAttribute('data-i18n-title');
        if (key) {
            node.setAttribute('title', siteT(key, node.getAttribute('title') || ''));
        }
    });
}

function siteTranslateActions() {
    document.querySelectorAll('.actions a.cta').forEach((link) => {
        const href = String(link.getAttribute('href') || '').split('?')[0].split('#')[0];
        if (href.endsWith('login.php')) {
            link.textContent = siteT('actions.login', link.textContent);
        } else if (href.endsWith('register.php')) {
            link.textContent = siteT('actions.register', link.textContent);
        } else if (href.endsWith('logout.php')) {
            link.textContent = siteT('actions.logout', link.textContent);
        }
    });
}

function siteInjectLanguageSwitcher() {
    const actions = document.querySelector('.header .actions');
    if (!actions || actions.querySelector('.language-switcher')) {
        return;
    }

    const wrap = document.createElement('label');
    wrap.className = 'language-switcher';
    wrap.innerHTML = `
        <span class="language-switcher__label">${siteT('switcher.label', 'Language')}</span>
        <select aria-label="${siteT('switcher.label', 'Language')}">
            <option value="en">${siteT('switcher.english', 'English')}</option>
            <option value="hi">${siteT('switcher.hindi', 'Hindi')}</option>
            <option value="mr">${siteT('switcher.marathi', 'Marathi')}</option>
        </select>
    `;

    const select = wrap.querySelector('select');
    select.value = siteGetLanguage();
    select.addEventListener('change', (event) => siteSetLanguage(event.target.value));

    const logoutLink = actions.querySelector('a[href$="logout.php"]');
    if (logoutLink) {
        actions.insertBefore(wrap, logoutLink);
    } else {
        actions.appendChild(wrap);
    }
}

function siteApplyLanguage() {
    siteInjectLanguageSwitcher();
    siteTranslateNav();
    siteTranslateDeclaredNodes();
    siteTranslateActions();
    const switcher = document.querySelector('.language-switcher select');
    if (switcher && switcher.value !== siteGetLanguage()) {
        switcher.value = siteGetLanguage();
    }
}

const siteImageLightboxState = {
    activeImage: null,
};

function siteIsViewableImage(img) {
    if (!(img instanceof HTMLImageElement)) {
        return false;
    }

    if (!img.getAttribute('src') && !img.currentSrc) {
        return false;
    }

    if (img.closest('.brand, .desktop-nav, .mobile-nav, .language-switcher, .popup-message, .site-image-lightbox')) {
        return false;
    }

    return Boolean(
        img.closest('main, .main-content, .section, .grid, .card, .gallery-card, .country-coin-card, .coin-card-image, .coin-preview-layout, .spotlight-visual, .favorites-section, #favorites-container, .modal-body, .coin-thumb, .gallery-img, .coin-image, #coin-image-preview')
    );
}

function siteGetImageFilename(src, fallbackName = 'image') {
    try {
        const url = new URL(src, window.location.href);
        const lastPart = decodeURIComponent(url.pathname.split('/').filter(Boolean).pop() || '');
        const cleaned = lastPart.replace(/[^a-z0-9._-]+/gi, '-').replace(/-+/g, '-').trim();
        return cleaned || `${fallbackName}.jpg`;
    } catch (_error) {
        return `${fallbackName}.jpg`;
    }
}

function siteEnsureImageLightbox() {
    if (document.getElementById('siteImageLightbox')) {
        return;
    }

    const lightbox = document.createElement('div');
    lightbox.id = 'siteImageLightbox';
    lightbox.className = 'site-image-lightbox';
    lightbox.setAttribute('aria-hidden', 'true');
    lightbox.innerHTML = `
        <div class="site-image-lightbox__dialog" role="dialog" aria-modal="true" aria-labelledby="siteImageLightboxTitle">
            <div class="site-image-lightbox__header">
                <div class="site-image-lightbox__meta">
                    <h3 id="siteImageLightboxTitle" class="site-image-lightbox__title">Image Preview</h3>
                    <p id="siteImageLightboxSubtitle" class="site-image-lightbox__subtitle">Click download to save this image.</p>
                </div>
                <div class="site-image-lightbox__actions">
                    <button type="button" class="site-image-lightbox__download">Download</button>
                    <button type="button" class="site-image-lightbox__close" aria-label="Close image preview">✕</button>
                </div>
            </div>
            <div class="site-image-lightbox__body">
                <img class="site-image-lightbox__image" alt="Image preview">
            </div>
        </div>
    `;

    document.body.appendChild(lightbox);

    const closeLightbox = () => {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('site-image-lock');
        siteImageLightboxState.activeImage = null;
    };

    const downloadActiveImage = async () => {
        const image = siteImageLightboxState.activeImage;
        if (!image) {
            return;
        }

        const source = image.currentSrc || image.src;
        if (!source) {
            showPopup('No downloadable image available.', 'error');
            return;
        }

        try {
            const response = await fetch(source, { cache: 'no-store' });
            const blob = await response.blob();
            const objectUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = objectUrl;
            const safeBase = (image.alt || 'image').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
            link.download = siteGetImageFilename(source, safeBase || 'image');
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
            showPopup('Image download started.', 'success');
        } catch (_error) {
            const fallback = document.createElement('a');
            fallback.href = source;
            fallback.target = '_blank';
            fallback.rel = 'noopener noreferrer';
            fallback.click();
        }
    };

    const previewImage = lightbox.querySelector('.site-image-lightbox__image');
    const titleEl = lightbox.querySelector('#siteImageLightboxTitle');
    const subtitleEl = lightbox.querySelector('#siteImageLightboxSubtitle');

    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            closeLightbox();
            return;
        }

        if (event.target.closest('.site-image-lightbox__close')) {
            closeLightbox();
            return;
        }

        if (event.target.closest('.site-image-lightbox__download')) {
            downloadActiveImage();
        }
    });

    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && lightbox.classList.contains('is-open')) {
            closeLightbox();
        }
    });

    window.siteOpenImageLightbox = (img) => {
        if (!siteIsViewableImage(img)) {
            return;
        }

        const source = img.currentSrc || img.src;
        if (!source) {
            return;
        }

        siteImageLightboxState.activeImage = img;
        previewImage.src = source;
        previewImage.alt = img.alt || 'Image preview';
        titleEl.textContent = img.alt || img.title || 'Image Preview';
        subtitleEl.textContent = img.closest('figure')?.querySelector('figcaption')?.textContent?.trim() || 'Click download to save this image.';
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('site-image-lock');
    };

    window.siteCloseImageLightbox = closeLightbox;
}

window.siteT = siteT;
window.siteSetLanguage = siteSetLanguage;
window.siteGetLanguage = siteGetLanguage;

// toggle sidebar visibility on small screens
const sidebarToggleBtn = document.getElementById('sidebarToggle');
const mainContent = document.querySelector('.main-content');
if (sidebarToggleBtn) {
    sidebarToggleBtn.addEventListener('click', () => {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.classList.toggle('active');
            if (mainContent) {
                if (sidebar.classList.contains('active')) {
                    mainContent.classList.add('shifted');
                } else {
                    mainContent.classList.remove('shifted');
                }
            }
        }
    });
}

// close sidebar when clicking outside
document.addEventListener('click', (e) => {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) return;
    const isClickInside = e.target.closest('.sidebar') || e.target.closest('#sidebarToggle');
    if (!isClickInside) {
        sidebar.classList.remove('active');
        if (mainContent) mainContent.classList.remove('shifted');
    }
});

document.addEventListener('click', (event) => {
    const img = event.target.closest('img');
    if (!img || !siteIsViewableImage(img)) {
        return;
    }

    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    siteEnsureImageLightbox();
    window.siteOpenImageLightbox(img);
}, true);

// highlight the current page link
window.addEventListener('DOMContentLoaded', () => {
    const links = document.querySelectorAll('.sidebar a');
    const current = window.location.pathname.split('/').pop();
    links.forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
    });

    // show login success message if redirected after login
    const params = new URLSearchParams(window.location.search);
    if (params.get('login') === 'success') {
        showPopup('Login successfully', 'success');
        history.replaceState(null, '', window.location.pathname);
    }

    // attach click handler for sidebar links
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            // Allow sidebar links to be clickable without login
            e.preventDefault();
            window.location = link.href;
        });
    });

    // attach listener for any search input on page
    const searchInputs = document.querySelectorAll('input[type="search"], .search input, input[placeholder="Search..."]');
    searchInputs.forEach(input => {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const loggedIn = window.userLoggedIn && window.userLoggedIn !== 'false';
                if (!loggedIn) {
                    e.preventDefault();
                    showLoginPopup();
                }
            }
        });
    });

    // global handler for clicks in main content area (only on interactive elements)
    document.body.addEventListener('click', function(e) {
        const loggedIn = window.userLoggedIn && window.userLoggedIn !== 'false';
        const isMain = e.target.closest('.main-content');
        if (!isMain) return;

        // determine whether click is on something actionable
        const actionEl = e.target.closest('a, button, [onclick], .info-card, .article-card, .explore-btn, img');
        if (!actionEl) return;

        // ignore clicks on login/register links or form fields
        if (e.target.closest('.login-btn') || e.target.closest('.register-btn')) return;
        if (e.target.closest('form')) return;

        if (!loggedIn) {
            e.preventDefault();
            showLoginPopup();
        } else {
            showPopup('Login successfully', 'success');
        }
    });
});

// popup helper
function showPopup(msg, type) {
    // remove existing notification if present
    const existing = document.querySelector('.popup-message');
    if (existing) existing.remove();
    const div = document.createElement('div');
    div.className = 'popup-message ' + type;
    div.innerText = msg;
    document.body.appendChild(div);
    // trigger animation
    setTimeout(() => div.classList.add('show'), 10);
    setTimeout(() => {
        div.classList.remove('show');
        setTimeout(() => div.remove(), 500);
    }, 3000);
}

// specialized login-required popup with button
function showLoginPopup() {
    const existing = document.querySelector('.popup-message');
    if (existing) existing.remove();
    const div = document.createElement('div');
    div.className = 'popup-message error';
    div.innerHTML = `${siteT('popup.loginFirst', 'Please login first')} <button class="popup-btn">${siteT('actions.login', 'Login')}</button>`;
    document.body.appendChild(div);
    setTimeout(() => div.classList.add('show'), 10);
    const btn = div.querySelector('.popup-btn');
    if (btn) {
        btn.addEventListener('click', () => {
            window.location = 'login.php';
        });
    }
    // auto-hide after longer interval
    setTimeout(() => {
        div.classList.remove('show');
        setTimeout(() => div.remove(), 500);
    }, 5000);
}

window.addEventListener('DOMContentLoaded', () => {
    siteApplyLanguage();
    siteEnsureImageLightbox();
});