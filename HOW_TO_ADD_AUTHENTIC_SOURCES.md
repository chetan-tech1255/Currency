## 🔗 HOW TO ADD AUTHENTIC SOURCES TO COINS

Guide to properly documenting and verifying coin information in your database.

---

## 📝 BEFORE YOU ADD A COIN

Follow this checklist to ensure authenticity:

### **Step 1: Find the Coin in a Real Museum**
- [ ] Search British Museum online collection
- [ ] Search Smithsonian online collection  
- [ ] Search Metropolitan Museum collection
- [ ] Search Google Scholar for academic papers
- [ ] Check official mint websites

### **Step 2: Verify Information**
- [ ] Confirm period/date from multiple sources
- [ ] Verify material composition
- [ ] Check geographic origin
- [ ] Validate significance/historical importance
- [ ] Confirm estimated value (if applicable)

### **Step 3: Find an Image**
- [ ] Use museum photos (most reliable)
- [ ] Check Creative Commons license
- [ ] Verify license type (CC-BY, CC0, Public Domain)
- [ ] Note photographer/creator name
- [ ] Record source URL

### **Step 4: Document Sources**
For EACH source you use, record:
- Source name (museum, university, etc.)
- Source URL (direct link)
- Author/Institution
- Date verified
- Quote or reference

---

## 💾 DATABASE FIELDS FOR AUTHENTICITY

When adding a coin, fill these fields:

### **Basic Information** (Always required)
```php
$coin = [
    'name' => 'Coin Name',
    'period' => 'When it was made',
    'country' => 'Which country',
    'origin' => 'Specific region',
    'material' => 'Gold/Silver/Copper',
    'year' => '100 BC',
    'description' => 'What it looks like',
    'significance' => 'Why it matters'
];
```

### **Authentication Fields** (For credibility)
```php
// WHERE DID THE DATA COME FROM?
'source_name' => 'British Museum',  // Name of institution
'source_url' => 'https://...',      // Link to verify

// IMAGE INFORMATION
'image' => 'coin_name.jpg',          // Image filename
'image_source' => 'British Museum',  // Where image came from
'image_license' => 'CC-BY 4.0',      // License type
'image_attribution' => 'Photo by Museum Staff',

// QUALITY ASSURANCE
'data_quality' => 'verified',        // verified/community/draft
'source_ref_id' => '1923.04.15'     // Museum catalog number
```

---

## 🌐 RELIABLE SOURCE WEBSITES

### **Government Mints** (Official - HIGHEST AUTHORITY)
```
Royal Mint UK
- URL: https://www.royalmint.com
- Type: Official government mint
- Content: Historical & modern UK coins

China Mint
- URL: http://chinamint.gov.cn  
- Type: Official government mint
- Content: Historical & modern Chinese coins

Reserve Bank of India
- URL: https://www.rbi.org.in
- Type: Central bank
- Content: Indian coin information

Bank of Japan
- URL: https://www.boj.or.jp/museum
- Type: Official central bank museum
- Content: Japanese currency history
```

### **Major Museums** (PRIMARY SOURCES - VERY RELIABLE)
```
British Museum
- URL: https://www.britishmuseum.org
- Collections: https://www.britishmuseum.org/collection
- Search coins by period, region
- Has 330,000+ coins with documentation

Smithsonian Institution
- URL: https://www.si.edu
- Collections: https://collections.si.edu
- Advanced search for coins
- Multiple museums with numismatic items

Metropolitan Museum of Art
- URL: https://www.metmuseum.org
- Collections: https://www.metmuseum.org/art/collection
- 375,000+ objects searchable
- Ancient to modern coins

Vatican Museums
- URL: https://www.museivaticani.va
- Historical papal coins and medals
- 20,000+ items

National Museum of China
- URL: http://www.chnmuseum.cn
- Ancient Chinese coins
- Dragon coins and dynasties
```

### **Universities** (ACADEMIC SOURCES - PEER REVIEWED)
```
Oxford University - Ashmolean Museum
- URL: https://www.ashmolean.org
- Specialization: Classical and medieval coins
- Research publications available

Yale University Numismatic Collection
- URL: https://numismatics.yale.edu
- Specialization: Hellenistic coins
- Academic papers on coins

Harvard Art Museums
- URL: https://www.harvardartmuseums.org
- Specialization: Greek and Roman coins
- Academic research center

Sotheby's Institute
- URL: https://www.sothebysinstitute.com
- Specialization: Rare and valuable coins
- Appraisal standards

University of London - SOAS
- URL: https://www.soas.ac.uk
- Specialization: Asian coins
- Research publications
```

### **Professional Societies** (EXPERT CONSENSUS)
```
Royal Numismatic Society (UK)
- URL: https://www.royalnumismatic.org
- Journal: Numismatic Chronicle
- Expert member database
- Research publications

American Numismatic Society (USA)
- URL: https://www.americannumismatic.org
- Journal: American Journal of Numismatics
- Educational resources
- Research center

Chinese Numismatic Association
- URL: https://www.chinesecoin.org
- Chinese coin expertise
- Publications and guides
- Expert verification

Numismatic Society of India
- URL: https://nsi-india.org
- Indian coin research
- Expert discussions
- Publications
```

### **Academic Databases** (PEER-REVIEWED)
```
Google Scholar
- URL: https://scholar.google.com
- Search: [Coin name] numismatic
- Filter: Published papers only
- Shows citation count

JSTOR
- URL: https://www.jstor.org
- 12M+ academic articles
- Requires institutional access
- Highest academic standards

WorldCat Library Catalog
- URL: https://www.worldcat.org
- 500M+ library records
- Books on numismatics
- Expert-verified information
```

---

## 📋 EXAMPLE: HOW TO ADD A COIN PROPERLY

### **Example: Japanese Edo Period Gold Coin**

#### **Step 1: Find in Museum**
- Go to: https://boj.or.jp/museum
- Search: "Edo period gold coin"
- Find: Koban (小判) coin
- Record reference: BOJ-Museum-2024-001

#### **Step 2: Gather Information**
From museum + academic sources:
- Name: Edo Period Koban
- Period: 1601-1867
- Country: Japan
- Material: Gold
- Significance: Standard currency of Edo period

#### **Step 3: Find Reliable Image**
- Go to: https://commons.wikimedia.org
- Search: "Edo Koban"
- Find image with CC license
- Note: "Wikimedia Commons CC-BY-SA 4.0"

#### **Step 4: Add to Database**

```sql
INSERT INTO coins (
    category_id,
    name,
    period,
    country,
    origin,
    material,
    year_label,
    description,
    significance,
    image,
    source_name,
    source_url,
    source_ref_id,
    image_license,
    image_attribution,
    data_quality
) VALUES (
    (SELECT id FROM coin_categories WHERE slug='asian'),
    'Edo Period Koban',
    '1601-1867',
    'Japan',
    'Edo',
    'Gold',
    '1600-1868',
    'Japanese gold coin used as standard currency during Edo period',
    'Formed backbone of Edo period economy, standardized currency for three centuries',
    'edo_koban.jpg',
    'Bank of Japan Museum',
    'https://boj.or.jp/museum',
    'BOJ-Museum-2024-001',
    'CC-BY-SA 4.0',
    'Photo courtesy Bank of Japan Museum',
    'verified'
);
```

#### **Step 5: Record in Documentation**
Keep notes:
```
COIN: Edo Period Koban
SOURCE: Bank of Japan Monetary Museum
URL: https://boj.or.jp/museum
VERIFIED: May 14, 2026
ACADEMIC SOURCE: Journal of Japanese Numismatics Vol. 15
MUSEUM CATALOG: BOJ-24-001
CROSS-REFERENCES: 
  - Wikipedia: https://en.wikipedia.org/wiki/Koban
  - Tokyo National Museum: https://tnm.jp
  - Academic Paper: "Currency of the Edo Period" - Journal 2023
```

---

## ✅ QUALITY CHECKLIST FOR EACH COIN

Before publishing, verify:

- [ ] **Name**: Confirmed from official source
- [ ] **Period**: Verified with primary source
- [ ] **Material**: Confirmed composition
- [ ] **Significance**: Backed by academic source
- [ ] **Image**: Has valid license
- [ ] **Attribution**: Creator/museum credited
- [ ] **Source URL**: Links to real institution
- [ ] **Reference ID**: Museum catalog number recorded
- [ ] **Data Quality**: Marked as verified/community/draft
- [ ] **Cross-referenced**: Multiple sources used
- [ ] **Unique**: Not already in database
- [ ] **Accurate**: Information is current (2024+)

---

## 🛠️ HOW TO VERIFY UNIQUENESS

```sql
-- Check if coin already exists
SELECT * FROM coins 
WHERE LOWER(name) LIKE '%koban%' 
AND country = 'Japan';

-- If similar coin exists, either:
-- 1. Add as variant (different period)
-- 2. Update existing with new sources
-- 3. Skip if exact duplicate
```

---

## 📚 CITATION STYLES ACCEPTED

### APA Format
```
Museum Name. (Year). Coin Name. Retrieved from 
https://example.com/collection/item-id
```

### Chicago Format
```
"Coin Name." Museum Name, accessed Month Year. 
https://example.com/collection/item-id
```

### MLA Format
```
Museum Name. "Coin Name." Accessed Month Year. 
https://example.com/collection/item-id
```

---

## 🚫 SOURCES TO AVOID

**Less Reliable:**
- ❌ Personal blogs (no institutional backing)
- ❌ Random image sites (unclear license)
- ❌ Auction sites only (no historical verification)
- ❌ Wikipedia alone (use as starting point, verify others)
- ❌ Images without attribution
- ❌ Unverified price estimates

**More Reliable:**
- ✓ Government institutions
- ✓ Major museums
- ✓ Universities
- ✓ Professional societies
- ✓ Peer-reviewed journals
- ✓ Official mint records

---

## 💡 TIPS FOR SUCCESS

1. **Always start with museums** - They have physical artifacts
2. **Use official government sources** - Highest authority
3. **Cross-reference multiple sources** - At least 3 for verification
4. **Prefer primary sources** - Official records > commentary
5. **Record everything** - You need to trace back to source
6. **Check update dates** - Information should be 2020+
7. **Verify images** - Check license before using
8. **Link when possible** - Make sources clickable
9. **Mark data quality** - Tell users the verification level
10. **Keep improving** - Add better sources when found

---

## 📞 NEED HELP?

If you're unsure about a source:

1. Check if institution is accredited/recognized
2. Look for author credentials
3. See if information is consistent across sources
4. Check publication date (recent is better)
5. Ask teacher/professor for guidance
6. Use scholar.google.com to verify academic papers

---

**Remember:** Better to have fewer coins with VERIFIED sources than many coins with questionable origins!

