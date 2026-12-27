<?php
function catalogSlugify(string $text): string {
 $s=strtolower(trim($text));
 $s=preg_replace('/[^a-z0-9]+/','-',$s)??'';
 $s=trim($s,'-');
 return $s!==''?$s:'category';
}

function catalogUniqueSlug(string $name,?int $parentId=null,int $excludeId=0): string {
 $base=catalogSlugify($name);
 if($parentId){
  $pSlug=scalar('SELECT slug FROM categories WHERE id=?',[$parentId]);
  if(is_string($pSlug)&&$pSlug!=='')$base=catalogSlugify($pSlug.'-'.$name);
 }
 $slug=$base;$i=2;
 while(true){
  $row=$excludeId
   ?one('SELECT id FROM categories WHERE slug=? AND id<>? LIMIT 1',[$slug,$excludeId])
   :one('SELECT id FROM categories WHERE slug=? LIMIT 1',[$slug]);
  if(!$row)return $slug;
  $slug=$base.'-'.$i;$i++;
 }
}

function ensureCatalogSchema(): void {
 static $ready=false;
 if($ready)return;
 $ready=true;
 global $db;
 try {
  $cols=[];
  foreach(all('SHOW COLUMNS FROM categories') as $col)$cols[$col['Field']]=true;
  if(empty($cols['parent_id']))$db->exec('ALTER TABLE categories ADD COLUMN parent_id INT UNSIGNED NULL DEFAULT NULL AFTER id');
  if(empty($cols['slug']))$db->exec('ALTER TABLE categories ADD COLUMN slug VARCHAR(120) NULL DEFAULT NULL AFTER name');
  if(empty($cols['image']))$db->exec("ALTER TABLE categories ADD COLUMN image VARCHAR(255) NOT NULL DEFAULT '' AFTER slug");
  if(empty($cols['sort_order']))$db->exec('ALTER TABLE categories ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER image');

  // Drop legacy single-column UNIQUE index on categories.name so subcategories (e.g. Men/Women under Watches, Footwear, Accessories) can share names.
  $indexes=[];
  foreach(all('SHOW INDEX FROM categories') as $idx){
   $k=$idx['Key_name'];
   if(!isset($indexes[$k]))$indexes[$k]=['non_unique'=>(int)$idx['Non_unique'],'cols'=>[]];
   $indexes[$k]['cols'][]=$idx['Column_name'];
  }
  foreach($indexes as $k=>$info){
   if($k!=='PRIMARY'&&$info['non_unique']===0&&count($info['cols'])===1&&$info['cols'][0]==='name'){
    $safeKey=str_replace('`','``',$k);
    $db->exec("ALTER TABLE categories DROP INDEX `{$safeKey}`");
   }
  }
  if(!isset($indexes['idx_categories_parent']))$db->exec('ALTER TABLE categories ADD INDEX idx_categories_parent (parent_id, sort_order)');
  if(!isset($indexes['idx_categories_slug']))$db->exec('ALTER TABLE categories ADD INDEX idx_categories_slug (slug)');

  // Ensure every existing category has a slug
  foreach(all("SELECT id,name,parent_id FROM categories WHERE slug IS NULL OR slug='' ORDER BY id ASC") as $row){
   $slug=catalogUniqueSlug((string)$row['name'],$row['parent_id']?(int)$row['parent_id']:null,(int)$row['id']);
   q('UPDATE categories SET slug=? WHERE id=?',[$slug,(int)$row['id']]);
  }

  // One-time idempotent seed of the requested categories, subcategories, and demo products
  if(setting('catalog_categories_v1')!=='1'){
   seedCatalogCategoriesAndDemo();
   setSetting('catalog_categories_v1','1');
  }
  if(setting('catalog_men_subcats_v2')!=='1'){
   seedMenSubcategoriesAndDemo();
   setSetting('catalog_men_subcats_v2','1');
  }
  if(setting('catalog_women_subcats_v1')!=='1'){
   seedWomenSubcategoriesAndDemo();
   setSetting('catalog_women_subcats_v1','1');
  }
 } catch(Throwable $e) {
  error_log('ZillZill catalog schema check failed: '.$e->getMessage());
 }
}

function catalogUpsertCategory(string $name,string $slug,?int $parentId,string $image,int $sortOrder): int {
 global $db;
 $existing=one('SELECT * FROM categories WHERE slug=? LIMIT 1',[$slug]);
 if(!$existing){
  if($parentId===null){
   $existing=one('SELECT * FROM categories WHERE parent_id IS NULL AND LOWER(name)=LOWER(?) LIMIT 1',[$name]);
  }else{
   $existing=one('SELECT * FROM categories WHERE parent_id=? AND LOWER(name)=LOWER(?) LIMIT 1',[$parentId,$name]);
  }
 }
 if($existing){
  $id=(int)$existing['id'];
  $img=$existing['image']!==''?$existing['image']:$image;
  q('UPDATE categories SET name=?,slug=?,parent_id=?,image=?,sort_order=?,active=1 WHERE id=?',[$name,$slug,$parentId,$img,$sortOrder,$id]);
  return $id;
 }
 q('INSERT INTO categories(parent_id,name,slug,image,sort_order,active) VALUES (?,?,?,?,?,1)',[$parentId,$name,$slug,$image,$sortOrder]);
 return (int)$db->lastInsertId();
}

function catalogSeedProduct(int $catId,string $sku,string $name,string $desc,string $color,string $image,string $sizes,int $pricePaise,int $comparePaise,int $stock): void {
 if(one('SELECT id FROM products WHERE sku=? LIMIT 1',[$sku]))return;
 q('INSERT INTO products(category_id,sku,name,description,color,image,sizes,price_paise,compare_paise,stock,active) VALUES (?,?,?,?,?,?,?,?,?,?,1)',[
  $catId,$sku,$name,$desc,$color,$image,$sizes,$pricePaise,$comparePaise,$stock
 ]);
}

function seedCatalogCategoriesAndDemo(): void {
 $menId=catalogUpsertCategory('Men','men',null,'/assets/p8.webp',1);
 $womenId=catalogUpsertCategory('Women','women',null,'/assets/story.webp',2);
 $watchesId=catalogUpsertCategory('Watches','watches',null,'/assets/p13.webp',3);
 $footwearId=catalogUpsertCategory('Footwear','footwear',null,'/assets/footwear-men-loafer.svg',4);
 $accessoriesId=catalogUpsertCategory('Accessories','accessories',null,'/assets/p15.webp',5);
 $jewelleryId=catalogUpsertCategory('Jewellery','jewellery',null,'/assets/jewellery-pendant.svg',6);

 $watchesMenId=catalogUpsertCategory('Men','watches-men',$watchesId,'/assets/p13.webp',1);
 $watchesWomenId=catalogUpsertCategory('Women','watches-women',$watchesId,'/assets/watch-women-gold.svg',2);

 $footwearMenId=catalogUpsertCategory('Men','footwear-men',$footwearId,'/assets/footwear-men-loafer.svg',1);
 $footwearWomenId=catalogUpsertCategory('Women','footwear-women',$footwearId,'/assets/footwear-women-mule.svg',2);

 $accMenId=catalogUpsertCategory('Men','accessories-men',$accessoriesId,'/assets/acc-men-leather.svg',1);
 $accWomenId=catalogUpsertCategory('Women','accessories-women',$accessoriesId,'/assets/acc-women-sunglasses.svg',2);

 // Men demo items
 catalogSeedProduct($menId,'ZZ-MEN-101','Solstice Linen Shirt','Breathable pure-linen button-down cut in a relaxed tailored silhouette for warm days and effortless layering.','Natural Cream','/assets/p3.webp','S,M,L,XL',179900,229900,18);
 catalogSeedProduct($menId,'ZZ-MEN-102','Monolith Heavyweight Tee','Combed 260 GSM cotton jersey with a structured neckline and clean drop-shoulder drape.','Pitch Black','/assets/p2.webp','S,M,L,XL',99900,129900,24);
 catalogSeedProduct($menId,'ZZ-MEN-103','Field Utility Cargo Trouser','Mid-rise relaxed cargo trousers in washed cotton twill with bellowed side pockets.','Olive','/assets/p6.webp','30,32,34,36',219900,269900,14);

 // Women demo items
 catalogSeedProduct($womenId,'ZZ-WMN-101','Atelier Pleated Wide Trouser','High-waisted double-pleated wide-leg trousers tailored from fluid suiting fabric.','Warm Sand','/assets/p4.webp','XS,S,M,L',219900,269900,16);
 catalogSeedProduct($womenId,'ZZ-WMN-102','Cloud Ribbed Everyday Tee','Soft stretch-cotton micro-rib tee with a flattering crew neck and refined sleeve length.','Ivory','/assets/p7.webp','XS,S,M,L',89900,119900,22);
 catalogSeedProduct($womenId,'ZZ-WMN-103','Linen Tailored Blazer','Single-breasted relaxed linen-blend blazer with soft structured shoulders and tonal lining.','Oat Cream','/assets/story.webp','XS,S,M,L',329900,399900,12);

 // Watches — Men demo items
 catalogSeedProduct($watchesMenId,'ZZ-WCH-M01','Obsidian Minimalist Watch','40mm matte-black stainless steel case with mineral crystal, baton indices and Italian leather strap.','Matte Black','/assets/p13.webp','One size',249900,319900,15);
 catalogSeedProduct($watchesMenId,'ZZ-WCH-M02','Meridian Steel Dress Watch','Brushed 316L stainless steel bracelet watch featuring a clean silver sunray dial and quartz movement.','Brushed Silver','/assets/p12.webp','One size',279900,349900,12);

 // Watches — Women demo items
 catalogSeedProduct($watchesWomenId,'ZZ-WCH-W01','Aurelia Mesh Dress Watch','Slim 32mm champagne-gold case paired with a luminous mother-of-pearl dial and fine Milanese mesh strap.','Champagne Gold','/assets/watch-women-gold.svg','One size',289900,359900,16);
 catalogSeedProduct($watchesWomenId,'ZZ-WCH-W02','Lumina Slim Steel Watch','Understated 34mm polished steel timepiece with a minimalist pearl-white dial and tapered link bracelet.','Pearl Silver','/assets/p12.webp','One size',259900,329900,14);

 // Footwear — Men demo items
 catalogSeedProduct($footwearMenId,'ZZ-FTW-M01','Siena Suede Penny Loafer','Hand-stitched calf suede penny loafers with a cushioned leather footbed and stacked welt sole.','Warm Tan','/assets/footwear-men-loafer.svg','UK 7,UK 8,UK 9,UK 10',349900,429900,14);
 catalogSeedProduct($footwearMenId,'ZZ-FTW-M02','Court Low Leather Sneaker','Minimalist full-grain leather low-top sneakers with tonal suede trim and durable rubber cupsole.','Off-White','/assets/footwear-men-sneaker.svg','UK 7,UK 8,UK 9,UK 10,UK 11',299900,379900,18);

 // Footwear — Women demo items
 catalogSeedProduct($footwearWomenId,'ZZ-FTW-W01','Vela Pointed Leather Mule','Sculpted pointed-toe slip-on mules in supple ivory leather set on a comfortable 45mm kitten heel.','Ivory','/assets/footwear-women-mule.svg','UK 4,UK 5,UK 6,UK 7',279900,349900,16);
 catalogSeedProduct($footwearWomenId,'ZZ-FTW-W02','Alba Suede Everyday Loafer','Soft unlined suede slip-on loafers crafted for all-day comfort and effortless smart-casual styling.','Sand Tan','/assets/footwear-men-loafer.svg','UK 4,UK 5,UK 6,UK 7',289900,359900,12);

 // Accessories — Men demo items
 catalogSeedProduct($accMenId,'ZZ-ACC-M01','Heritage Leather Belt & Cardholder Set','Full-grain espresso leather belt with brushed brass buckle paired with a slim 5-slot cardholder.','Espresso Brown','/assets/acc-men-leather.svg','One size',169900,219900,20);
 catalogSeedProduct($accMenId,'ZZ-ACC-M02','Sandstone Twill Everyday Cap','Six-panel washed cotton twill cap with curved brim and adjustable metal slide closure.','Warm Beige','/assets/p14.webp','Adjustable',64900,89900,25);

 // Accessories — Women demo items
 catalogSeedProduct($accWomenId,'ZZ-ACC-W01','Riviera Tortoise Sunglasses & Silk Scarf','UV400 warm tortoiseshell acetate frames paired with a lustrous ivory mulberry-silk neck scarf.','Tortoiseshell / Ivory','/assets/acc-women-sunglasses.svg','One size',189900,249900,18);
 catalogSeedProduct($accWomenId,'ZZ-ACC-W02','Atelier Heavy Canvas Tote','Structured 16 oz cotton canvas carryall with reinforced top handles and interior slip pocket.','Espresso Brown','/assets/p15.webp','One size',119900,149900,20);

 // Jewellery demo items
 catalogSeedProduct($jewelleryId,'ZZ-JWL-101','Aurelia Coin Pendant Necklace','18k gold-plated sterling silver medallion pendant suspended on a delicate adjustable cable chain.','18k Gold','/assets/jewellery-pendant.svg','One size',149900,189900,20);
 catalogSeedProduct($jewelleryId,'ZZ-JWL-102','Sculpted Twist Hoops & Cuff Set','Architectural brushed-gold twisted hoop earrings paired with a matching lightweight open cuff bracelet.','Brushed Gold','/assets/jewellery-hoops-cuff.svg','One size',179900,229900,18);
}

function seedMenSubcategoriesAndDemo(): void {
 $menId=catalogUpsertCategory('Men','men',null,'/assets/p8.webp',1);

 $tshirtsId=catalogUpsertCategory('T-shirts','men-t-shirts',$menId,'/assets/p2.webp',1);
 $shirtsId=catalogUpsertCategory('Shirts','men-shirts',$menId,'/assets/p3.webp',2);
 $jacketsId=catalogUpsertCategory('Jackets & Hoodies','men-jackets-hoodies',$menId,'/assets/p5.webp',3);
 $pantsId=catalogUpsertCategory('Pants','men-pants',$menId,'/assets/p11.webp',4);
 $trousersId=catalogUpsertCategory('Trousers','men-trousers',$menId,'/assets/p6.webp',5);
 $overshirtsId=catalogUpsertCategory('Overshirts','men-overshirts',$menId,'/assets/p8.webp',6);

 // Re-assign earlier Men demo products into their matching subcategories
 q('UPDATE products SET category_id=? WHERE sku=?',[$tshirtsId,'ZZ-MEN-102']);
 q('UPDATE products SET category_id=? WHERE sku=?',[$shirtsId,'ZZ-MEN-101']);
 q('UPDATE products SET category_id=? WHERE sku=?',[$trousersId,'ZZ-MEN-103']);

 // T-shirts demo items
 catalogSeedProduct($tshirtsId,'ZZ-MEN-102','Monolith Heavyweight Tee','Combed 260 GSM cotton jersey with a structured neckline and clean drop-shoulder drape.','Pitch Black','/assets/p2.webp','S,M,L,XL',99900,129900,24);
 catalogSeedProduct($tshirtsId,'ZZ-MEN-TS02','Core Supima Crew Tee','Ultra-soft Supima cotton everyday crew-neck tee tailored for a clean modern fit.','Charcoal','/assets/p2.webp','S,M,L,XL',89900,119900,20);

 // Shirts demo items
 catalogSeedProduct($shirtsId,'ZZ-MEN-101','Solstice Linen Shirt','Breathable pure-linen button-down cut in a relaxed tailored silhouette for warm days and effortless layering.','Natural Cream','/assets/p3.webp','S,M,L,XL',179900,229900,18);
 catalogSeedProduct($shirtsId,'ZZ-MEN-SH02','Oxford Tailored Everyday Shirt','Crisp brushed-cotton Oxford shirt with a soft button-down collar and curved hem.','Chalk White','/assets/p3.webp','S,M,L,XL',189900,239900,16);

 // Jackets & Hoodies demo items
 catalogSeedProduct($jacketsId,'ZZ-MEN-JH01','Atelier Heavyweight Fleece Hoodie','420 GSM looped cotton-fleece pullover hoodie with structured double-lined hood and kangaroo pocket.','Charcoal Black','/assets/p5.webp','S,M,L,XL',229900,289900,16);
 catalogSeedProduct($jacketsId,'ZZ-MEN-JH02','Urban Structured Zip Hoodie','Mid-weight brushed fleece layer finished with matte metal hardware and ribbed cuffs.','Obsidian','/assets/p5.webp','S,M,L,XL',249900,319900,14);

 // Pants demo items
 catalogSeedProduct($pantsId,'ZZ-MEN-PN01','Indigo Straight Selvedge Jeans','13 oz rigid cotton denim cut in a classic straight leg with tonal contrast stitching.','Deep Indigo','/assets/p11.webp','30,32,34,36',219900,279900,18);
 catalogSeedProduct($pantsId,'ZZ-MEN-PN02','Relaxed Tapered Everyday Denim','Washed mid-weight denim engineered with subtle comfort stretch for all-day movement.','Rinse Indigo','/assets/p11.webp','30,32,34,36',199900,249900,16);

 // Trousers demo items
 catalogSeedProduct($trousersId,'ZZ-MEN-103','Field Utility Cargo Trouser','Mid-rise relaxed cargo trousers in washed cotton twill with bellowed side pockets.','Olive','/assets/p6.webp','30,32,34,36',219900,269900,14);
 catalogSeedProduct($trousersId,'ZZ-MEN-TR02','Tailored Cotton Chino Trouser','Clean flat-front cotton twill chinos with a refined tapered leg for smart-casual dressing.','Olive Drab','/assets/p6.webp','30,32,34,36',189900,239900,18);

 // Overshirts demo items
 catalogSeedProduct($overshirtsId,'ZZ-MEN-OS01','Terra Textured Twill Overshirt','Heavyweight brushed cotton twill overshirt with dual chest pockets for effortless layering.','Warm Tan','/assets/p8.webp','S,M,L,XL',219900,279900,15);
 catalogSeedProduct($overshirtsId,'ZZ-MEN-OS02','Brushed Flannel Utility Shacket','Soft peached flannel shirt-jacket designed to bridge crisp mornings and relaxed evenings.','Camel Tan','/assets/p8.webp','S,M,L,XL',239900,299900,12);
}

function seedWomenSubcategoriesAndDemo(): void {
 $womenId=catalogUpsertCategory('Women','women',null,'/assets/story.webp',2);

 $blazersId=catalogUpsertCategory('Blazers & Outerwear','women-blazers-outerwear',$womenId,'/assets/p9.webp',1);
 $topsId=catalogUpsertCategory('Tops & Tees','women-tops-tees',$womenId,'/assets/p7.webp',2);
 $knitwearId=catalogUpsertCategory('Knitwear','women-knitwear',$womenId,'/assets/p10.webp',3);
 $trousersId=catalogUpsertCategory('Trousers & Bottoms','women-trousers-bottoms',$womenId,'/assets/p4.webp',4);

 // Re-assign earlier Women demo products into their matching subcategories
 q('UPDATE products SET category_id=? WHERE sku=?',[$blazersId,'ZZ-WMN-103']);
 q('UPDATE products SET category_id=? WHERE sku=?',[$topsId,'ZZ-WMN-102']);
 q('UPDATE products SET category_id=? WHERE sku=?',[$trousersId,'ZZ-WMN-101']);

 // Blazers & Outerwear demo items
 catalogSeedProduct($blazersId,'ZZ-WMN-103','Linen Tailored Blazer','Single-breasted relaxed linen-blend blazer with soft structured shoulders and tonal lining.','Oat Cream','/assets/story.webp','XS,S,M,L',329900,399900,12);
 catalogSeedProduct($blazersId,'ZZ-WMN-BL02','Form Structured Black Blazer','Sharp single-breasted suiting blazer with peaked lapels, welt pockets and a fluid drape.','Jet Black','/assets/p9.webp','XS,S,M,L',349900,429900,15);

 // Tops & Tees demo items
 catalogSeedProduct($topsId,'ZZ-WMN-102','Cloud Ribbed Everyday Tee','Soft stretch-cotton micro-rib tee with a flattering crew neck and refined sleeve length.','Ivory','/assets/p7.webp','XS,S,M,L',89900,119900,22);
 catalogSeedProduct($topsId,'ZZ-WMN-TP02','Satin Drape Boat-Neck Top','Lightweight matte-satin sleeveless top with a clean boat neckline for effortless day-to-evening styling.','Pearl Ivory','/assets/p7.webp','XS,S,M,L',139900,179900,18);

 // Knitwear demo items
 catalogSeedProduct($knitwearId,'ZZ-WMN-KN01','Muse Soft Ribbed Knit Sweater','Relaxed fisherman-rib knit pullover spun from a breathable cotton-merino blend.','Ivory Cream','/assets/p10.webp','XS,S,M,L',169900,219900,18);
 catalogSeedProduct($knitwearId,'ZZ-WMN-KN02','Atelier Merino Crew Cardigan','Fine-gauge button-front knit cardigan with tonal horn buttons and ribbed cuffs.','Warm Oat','/assets/p10.webp','XS,S,M,L',229900,289900,14);

 // Trousers & Bottoms demo items
 catalogSeedProduct($trousersId,'ZZ-WMN-101','Atelier Pleated Wide Trouser','High-waisted double-pleated wide-leg trousers tailored from fluid suiting fabric.','Warm Sand','/assets/p4.webp','XS,S,M,L',219900,269900,16);
 catalogSeedProduct($trousersId,'ZZ-WMN-TB02','Tailored High-Waist Linen Trouser','Relaxed straight-leg linen-blend trousers with clean front darts and side slant pockets.','Sand Beige','/assets/p4.webp','XS,S,M,L',229900,289900,16);
}

function topCategories(bool $onlyActive=true): array {
 ensureCatalogSchema();
 $where=$onlyActive?'parent_id IS NULL AND active=1':'parent_id IS NULL';
 return all("SELECT * FROM categories WHERE {$where} ORDER BY sort_order ASC, id ASC");
}

function subCategories(int $parentId,bool $onlyActive=true): array {
 ensureCatalogSchema();
 $where=$onlyActive?'parent_id=? AND active=1':'parent_id=?';
 return all("SELECT * FROM categories WHERE {$where} ORDER BY sort_order ASC, id ASC",[$parentId]);
}

function allCategoriesHierarchical(bool $onlyActive=true): array {
 ensureCatalogSchema();
 $tops=topCategories($onlyActive);
 $out=[];
 foreach($tops as $t){
  $t['display_name']=$t['name'];
  $t['is_sub']=false;
  $out[]=$t;
  foreach(subCategories((int)$t['id'],$onlyActive) as $sub){
   $sub['display_name']=$t['name'].' — '.$sub['name'];
   $sub['parent_name']=$t['name'];
   $sub['is_sub']=true;
   $out[]=$sub;
  }
 }
 return $out;
}

function findCategoryBySlug(string $slug): ?array {
 ensureCatalogSchema();
 $slug=strtolower(trim($slug));
 if($slug==='')return null;
 return one('SELECT * FROM categories WHERE slug=? AND active=1 LIMIT 1',[$slug]);
}

function findCategoryById(int $id,bool $onlyActive=true): ?array {
 ensureCatalogSchema();
 if($id<=0)return null;
 return one('SELECT * FROM categories WHERE id=?'.($onlyActive?' AND active=1':'').' LIMIT 1',[$id]);
}

function categoryTreeIds(int $catId): array {
 ensureCatalogSchema();
 $ids=[$catId];
 foreach(all('SELECT id FROM categories WHERE parent_id=? AND active=1',[$catId]) as $c){
  $ids[]=(int)$c['id'];
 }
 return $ids;
}

function categoryUrl(array $c): string {
 $slug=(string)($c['slug']??'');
 if($slug!=='')return '/?page=category&slug='.rawurlencode($slug);
 return '/?page=shop&category='.(int)$c['id'];
}

function catalogSearchNormExpr(string $col): string {
 return "CONCAT(' ', LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$col},''), ',', ' '), '.', ' '), '/', ' '), '(', ' '), ')', ' ')), ' ')";
}

function catalogSearchTokenize(string $search): array {
 $raw=strtolower(trim($search));
 if($raw==='')return [];
 $raw=preg_replace('/\bt\s+shirts?\b/','t-shirt',$raw)??$raw;
 $raw=preg_replace('/\bshirt\s+jackets?\b/','shacket',$raw)??$raw;
 $parts=preg_split('/\s+/',$raw)?:[];
 $stop=['for','of','in','the','a','an','to','with','and','&','by','on','at','from','wear','wearing','best','new','latest','buy','online','shop','show','me','all'];
 $tokens=[];
 foreach($parts as $tok){
  $tok=trim($tok,".,/()[]'\"");
  if($tok===''||in_array($tok,$stop,true))continue;
  if(in_array($tok,["men's",'mens','male','gents','boys'],true))$tok='men';
  elseif(in_array($tok,["women's",'womens','female','ladies','girls','woman'],true))$tok='women';
  elseif($tok==='jewelry')$tok='jewellery';
  $tokens[]=$tok;
  if(count($tokens)>=6)break;
 }
 return array_values(array_unique($tokens));
}

function catalogTokenVariants(string $tok): array {
 $variants=[$tok];
 if(strlen($tok)>4&&substr($tok,-2)==='es')$variants[]=substr($tok,0,-2);
 if(strlen($tok)>3&&substr($tok,-1)==='s')$variants[]=substr($tok,0,-1);
 if(strlen($tok)>=3&&substr($tok,-1)!=='s'){
  $variants[]=$tok.'s';
  if(preg_match('/(ch|sh|x|z)$/',$tok))$variants[]=$tok.'es';
 }
 if(in_array($tok,['tshirt','tshirts','t-shirt','t-shirts','tee','tees'],true)){
  $variants=['t-shirt','t-shirts','tshirt','tshirts','tee','tees'];
 }
 return array_values(array_unique(array_filter($variants,static fn($v)=>$v!=='')));
}

function catalogCategoryKeywords(string $name): array {
 $n=strtolower(trim($name));
 $direct=[];$hints=[];
 foreach(preg_split('/[\s&\/,]+/',$n)?:[] as $w){
  $w=trim($w);
  if($w==='')continue;
  $direct=array_merge($direct,catalogTokenVariants($w));
 }
 $directAliases=[
  'watches'=>['watch','watches','timepiece','timepieces'],
  'footwear'=>['footwear','shoe','shoes'],
  'accessories'=>['accessory','accessories'],
  'jewellery'=>['jewellery','jewelry'],
  't-shirts'=>['t-shirt','t-shirts','tshirt','tshirts','tee','tees'],
  'shirts'=>['shirt','shirts'],
  'jackets & hoodies'=>['jacket','jackets','hoodie','hoodies'],
  'pants'=>['pant','pants'],
  'trousers'=>['trouser','trousers'],
  'overshirts'=>['overshirt','overshirts'],
  'blazers & outerwear'=>['blazer','blazers','outerwear','coat','coats','jacket','jackets'],
  'tops & tees'=>['top','tops','tee','tees','t-shirt','t-shirts','tshirt','tshirts'],
  'knitwear'=>['knitwear','knit','knits','sweater','sweaters','cardigan','cardigans','pullover','pullovers'],
  'trousers & bottoms'=>['trouser','trousers','bottom','bottoms','pant','pants'],
  'men'=>['men'],
  'women'=>['women'],
 ];
 $hintAliases=[
  'footwear'=>['sneaker','sneakers','loafer','loafers','mule','mules','boot','boots','heel','heels','sandal','sandals'],
  'accessories'=>['belt','belts','cap','caps','tote','totes','bag','bags','sunglasses','scarf','scarves','cardholder','wallet','wallets'],
  'jewellery'=>['necklace','necklaces','pendant','pendants','earring','earrings','hoop','hoops','bracelet','bracelets','cuff','cuffs','ring','rings'],
  'pants'=>['jean','jeans','denim'],
  'trousers'=>['chino','chinos','cargo','cargos'],
  'overshirts'=>['shacket','shackets'],
 ];
 if(isset($directAliases[$n]))$direct=array_merge($direct,$directAliases[$n]);
 if(isset($hintAliases[$n]))$hints=array_merge($hints,$hintAliases[$n]);
 return [array_values(array_unique($direct)),array_values(array_unique($hints))];
}

function catalogResolveSmartSearch(string $search,int $explicitCatId=0): array {
 $tokens=catalogSearchTokenize($search);
 if(!$tokens||$explicitCatId>0){
  return ['category_id'=>$explicitCatId,'auto_category'=>null,'remaining_tokens'=>$tokens];
 }
 $cats=allCategoriesHierarchical(true);
 $best=null;$bestScore=0;$bestConsumed=[];
 foreach($cats as $c){
  [$cDirect,$cHints]=catalogCategoryKeywords((string)$c['name']);
  $cAll=array_merge($cDirect,$cHints);
  $isSub=!empty($c['is_sub']);
  if(!$isSub){
   $matchedDirect=[];$matchedAny=[];
   foreach($tokens as $t){
    if(in_array($t,$cDirect,true))$matchedDirect[]=$t;
    if(in_array($t,$cAll,true))$matchedAny[]=$t;
   }
   if(!$matchedAny)continue;
   $score=($matchedDirect?50:35)+count($matchedAny)*5;
   if($score>$bestScore){
    $best=$c;$bestScore=$score;$bestConsumed=$matchedDirect;
   }
  }else{
   [$pDirect,$pHints]=catalogCategoryKeywords((string)($c['parent_name']??''));
   $pAll=array_merge($pDirect,$pHints);
   $pMatchDirect=[];$pMatchAny=[];$cMatchDirect=[];$cMatchAny=[];
   foreach($tokens as $t){
    if(in_array($t,$pDirect,true))$pMatchDirect[]=$t;
    if(in_array($t,$pAll,true))$pMatchAny[]=$t;
    if(in_array($t,$cDirect,true))$cMatchDirect[]=$t;
    if(in_array($t,$cAll,true))$cMatchAny[]=$t;
   }
   if(!$pMatchAny||!$cMatchAny)continue;
   // Ensure distinct tokens matched parent and child
   $union=array_values(array_unique(array_merge($pMatchAny,$cMatchAny)));
   if(count($union)<2)continue;
   $score=100+count($union)*10+(($pMatchDirect&&$cMatchDirect)?10:0);
   if($score>$bestScore){
    $best=$c;$bestScore=$score;
    $bestConsumed=array_values(array_unique(array_merge($pMatchDirect,$cMatchDirect)));
   }
  }
 }
 if(!$best){
  return ['category_id'=>0,'auto_category'=>null,'remaining_tokens'=>$tokens];
 }
 $remaining=array_values(array_diff($tokens,$bestConsumed));
 return ['category_id'=>(int)$best['id'],'auto_category'=>$best,'remaining_tokens'=>$remaining];
}

function catalogSearchClause(string $search,?array $preTokens=null): array {
 $tokens=$preTokens!==null?$preTokens:catalogSearchTokenize($search);
 if(!$tokens)return ['',[]];
 $fields=['p.name','p.description','p.color','p.sku','c.name','pc.name'];
 $normCols=array_map('catalogSearchNormExpr',$fields);
 $clauses=[];$args=[];
 foreach($tokens as $tok){
  $variants=catalogTokenVariants($tok);
  $orParts=[];
  foreach($variants as $v){
   $like='% '.$v.' %';
   $colChecks=[];
   foreach($normCols as $expr){
    $colChecks[]="{$expr} LIKE ?";
    $args[]=$like;
   }
   $orParts[]='('.implode(' OR ',$colChecks).')';
  }
  $clauses[]='('.implode(' OR ',$orParts).')';
 }
 if(!$clauses)return ['',[]];
 return [' AND '.implode(' AND ',$clauses),$args];
}
