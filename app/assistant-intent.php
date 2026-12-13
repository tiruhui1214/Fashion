<?php
declare(strict_types=1);
// Local intent gate: product retrieval/model calls are reserved for shopping requests.
function assistant_intent(string $message): string
{
    $m = mb_strtolower(trim(assistant_normalize_message($message)));
    if (preg_match('/^(?:hi|hello|hey|good (?:morning|afternoon|evening)|你好|您好|嗨|哈啰|哈喽)[\s!！,.，。?？]*$/u', $m))
        return 'greeting';
    if (preg_match('/what can you do|how can you help|how do i use|你能做什么|你可以做什么|怎么使用|如何使用/u', $m))
        return 'help';
    if (preg_match('/(?:don.t|do not) like|none of these|not my style|没有喜欢|不喜欢|都不喜欢|换一批/u', $m))
        return 'dislike';
    if (preg_match('/(?:style|complete|match).*\b(?:my |the |selected )?(?:bag|cart)\b|购物车.*(?:搭配|推荐)|(?:搭配|推荐).*购物车/u', $m))
        return 'bag';
    // Explicit unrelated requests are not shopping refinements even if they contain a colour/number.
    if (preg_match('/weather|天气|write.{0,20}(?:code|essay)|写代码|编程|股票|cryptocurrency|bitcoin|football|数学题/u', $m))
        return 'unrelated';
    if (preg_match('/what size (?:should|would|do|fits)|recommend (?:me )?a size|which size|size guide|尺码推荐|推荐.*尺码|什么尺码|怎么选尺码|(?:saiz|size) apa|cadangkan (?:saiz|size)|panduan (?:saiz|size)/iu', $m) || (assistant_explicit_size($m) === '' && assistant_child_age($m) !== null))
        return 'sizing';
    if (preg_match('/\b(?:shirt|shirts|top|tops|blouse|blouses|tee|tees|t-shirt|trousers|pants|jeans|skirt|skirts|shorts|dress|dresses|jacket|jackets|coat|coats|blazer|blazers|outfit|outfits|clothes|clothing|fashion|wear|workwear|shoes|sneakers|accessories|belt|scarf|women|men|kids|black|white|ivory|beige|blue|red|green|brown|grey|gray|pink|clay|sage|sand|ink|minimalist|elegant|classic|sporty|streetwear|work|dinner|casual|party|school|travel|budget|size|recommend|suggest|XS|S|M|L|XL|XXL)\b|smart casual|\brm\s*\d|女装|男装|童装|上衣|衬衫|裤|裙|外套|穿搭|衣服|衣裳|服装|尺码|颜色|预算|推荐|搭配|简约|上班|上课|日常|晚餐|旅行|陶土|鼠尾草|沙色|黑色|白色|红色|蓝色|绿色|棕色|粉色|米色|不限|any (?:style|occasion|size|colou?r)|no budget limit|start over|reset preferences|重新开始|重置偏好|any department|all departments|男女都可以/iu', $m))
        return 'shopping';
    if (assistant_explicit_size($m) !== '' || assistant_kids_audience($m) !== '')
        return 'shopping';
    return 'unknown';
}
function assistant_preferences(string $message, array $previous): array
{
    $message = assistant_normalize_message($message);
    $p = parse_preferences($message, $previous);
    foreach (['女装' => 'Women', '男装' => 'Men', '童装' => 'Kids'] as $term => $department)
        if (mb_strpos($message, $term) !== false)
            $p['department'] = $department;
    if (preg_match('/上衣|衬衫/u', $message))
        $p['product_type'] = 'top';
    elseif (preg_match('/裤|半身裙/u', $message))
        $p['product_type'] = 'bottom';
    elseif (preg_match('/连衣裙/u', $message))
        $p['product_type'] = 'dress';
    elseif (preg_match('/外套/u', $message))
        $p['product_type'] = 'outer';
    $audience = assistant_kids_audience($message);
    if ($audience !== '') {
        if (($previous['department'] ?? '') !== 'Kids' && !assistant_explicit_size($message))
            $p['size'] = '';
        $p['department'] = 'Kids';
        $p['kids_audience'] = $audience;
    } elseif (($p['department'] ?? '') !== 'Kids' || preg_match('/(?:any kids collection|不限男女童)/iu', $message)) {
        unset($p['kids_audience']);
    }
    if (($size = assistant_explicit_size($message)) !== '')
        $p['size'] = $size;
    return $p;
}
function assistant_has_brief(array $p): bool
{
    return !empty($p['product_type']) || !empty($p['occasion']) || !empty($p['style']);
}

function assistant_language(string $message, string $previous = 'en'): string
{
    if (preg_match('/[\x{4e00}-\x{9fff}]/u', $message))
        return 'zh';
    if (preg_match('/\b(?:hai|helo|salam|selamat|khabar|saya|nak|mahu|ingin|tolong|cadang\w*|baju|kemeja|seluar|pakaian|wanita|perempuan|lelaki|kanak|warna|saiz|tahun|bajet|hitam|putih|biru|merah|hijau|kelabu|coklat|krim|kerja|sekolah|kasual|troli|tukar|suka|cuaca|mulakan|mula|semula|mencari|boleh)\b/iu', $message))
        return 'ms';
    if (preg_match('/\b(?:hello|hi|hey|recommend|suggest|change|shirt|trousers|outfit|what|how|black|white|blue|red|budget|work|casual)\b/iu', $message))
        return 'en';
    return in_array($previous, ['en', 'zh', 'ms'], true) ? $previous : 'en';
}
function assistant_normalize_message(string $message): string
{
    $terms = [
        'apa yang boleh anda lakukan' => 'what can you do',
        'apa yang awak boleh buat' => 'what can you do',
        'boleh bantu apa' => 'what can you do',
        'bagaimana nak guna' => 'how do i use',
        'selamat pagi' => 'good morning',
        'selamat petang' => 'good afternoon',
        'selamat malam' => 'good evening',
        'apa khabar' => 'hello',
        'assalamualaikum' => 'hello',
        'salam' => 'hello',
        'hai' => 'hello',
        'helo' => 'hello',
        'tidak suka' => 'do not like',
        'tak suka' => 'do not like',
        'tak berkenan' => 'not my style',
        'padankan troli saya' => 'style my bag',
        'padankan pakaian dalam troli' => 'style my bag',
        'cadangkan padanan troli' => 'style my bag',
        'mulakan semula' => 'start over',
        'mula semula' => 'start over',
        'semua kategori' => 'any department',
        'apa-apa saiz' => 'any size',
        'apa-apa warna' => 'any color',
        'tiada had bajet' => 'no budget limit',
        'apa-apa gaya' => 'any style',
        'merah jambu' => 'pink',
        'biru laut' => 'blue',
        'kelabu' => 'grey',
        'hitam' => 'black',
        'putih' => 'white',
        'biru' => 'blue',
        'merah' => 'red',
        'hijau' => 'green',
        'coklat' => 'brown',
        'krim' => 'ivory',
        'kanak-kanak' => 'Kids',
        'kanak kanak' => 'Kids',
        'budak' => 'Kids',
        'wanita' => 'Women',
        'perempuan' => 'Women',
        'lelaki' => 'Men',
        'kemeja-t' => 't-shirt',
        'kemeja' => 'shirt',
        'baju' => 'top',
        'seluar' => 'trousers',
        'gaun' => 'dress',
        'jaket' => 'jacket',
        'kot' => 'coat',
        'kasut' => 'shoes',
        'aksesori' => 'accessories',
        'pakaian' => 'outfit',
        'minimalis' => 'minimalist',
        'klasik' => 'classic',
        'elegan' => 'elegant',
        'kasual' => 'casual',
        'santai' => 'casual',
        'kerja' => 'work',
        'pejabat' => 'work',
        'sekolah' => 'school',
        'majlis' => 'party',
        'melancong' => 'travel',
        'saiz' => 'size',
        'bajet' => 'budget',
        'bawah' => 'budget',
        'warna' => 'color',
        'tukar kepada' => 'change to',
        'tukar' => 'change',
        'cadangkan' => 'recommend',
        'cadangan' => 'suggest',
        'padankan' => 'style',
        'troli' => 'cart',
        'cuaca' => 'weather',
    ];
    uksort($terms, static fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    foreach ($terms as $from => $to)
        $message = preg_replace('/(?<![\p{L}\p{N}])' . preg_quote($from, '/') . '(?![\p{L}\p{N}])/iu', $to, $message);
    return $message;
}
function assistant_local_reply(string $language, string $english, string $chinese): string
{
    if ($language === 'zh')
        return $chinese;
    if ($language !== 'ms')
        return $english;
    $replies = [
        'Hello! I can help you find HIFIVE pieces. What are you shopping for today?' => 'Helo! Saya boleh bantu anda memilih pakaian HIFIVE. Anda sedang mencari pakaian apa?',
        'I can find available clothes by department, colour, size, occasion and budget per item, or suggest complementary pieces for selected bag items. Tell me what you need.' => 'Saya boleh mencari pakaian mengikut kategori, warna, saiz, acara dan bajet setiap item, atau mencadangkan padanan untuk item yang dipilih dalam troli. Beritahu saya keperluan anda.',
        'What would you like to change: style, colour, size or budget? For example: change to black.' => 'Apa yang ingin diubah: gaya, warna, saiz atau bajet? Contohnya: tukar kepada hitam.',
        'I can help with HIFIVE clothing and outfit choices. Tell me a garment, occasion, colour or budget so I can help.' => 'Saya membantu memilih pakaian dan padanan HIFIVE. Beritahu jenis pakaian, acara, warna atau bajet supaya saya boleh membantu.',
        'Add a piece to your bag and select it first, then ask me to style your bag.' => 'Tambah pakaian ke troli dan tandakan item tersebut dahulu, kemudian minta saya mencadangkan padanan.',
        'Are you shopping for Women, Men or Kids?' => 'Anda mencari pakaian wanita, lelaki atau kanak-kanak?',
        'What type of clothing or occasion do you have in mind? For example: a shirt, trousers or a work outfit.' => 'Apakah jenis pakaian atau acara yang anda inginkan? Contohnya: kemeja, seluar atau pakaian kerja.',
        'No matching products found. Try changing your colour, size, style or budget.' => 'Tiada produk yang sepadan. Cuba ubah warna, saiz, gaya atau bajet.',
    ];
    if (str_starts_with($english, 'Suggested: '))
        return 'Cadangan: ' . substr($english, 11, -strlen('. Explore the pieces below.')) . '. Lihat produk di bawah.';
    return $replies[$english] ?? $english;
}

function assistant_child_age(string $message): ?int
{
    if (preg_match('/(?<![\d.-])(\d{1,2})(?:\s*[- ]?\s*years?\s*[- ]?\s*old\b|\s*yo\b|\s*tahun\b|\s*[岁歲])/iu', $message, $match))
        return (int) $match[1];
    return null;
}

function assistant_explicit_size(string $message): string
{
    $sizes = '(XXL|XL|XS|S|M|L|[3579]\s*[-–]\s*(?:4|6|8|10)\s*Y)';
    if (preg_match('/(?:\b(?:size|saiz|wear|pakai)\s*[:：]?\s*|尺码\s*)' . $sizes . '\b|(?:^|[\s\/])' . $sizes . '\s*[?？。!！]*$|\b' . $sizes . '\s*[号號码碼]/iu', $message, $match)) {
        foreach (array_slice($match, 1) as $value)
            if ($value !== '')
                return strtoupper(preg_replace('/\s+/', '', str_replace('–', '-', $value)));
    }
    foreach (['小码'=>'S','中码'=>'M','大码'=>'L'] as $label=>$size)
        if (str_contains($message, $label))
            return $size;
    if (preg_match('/(?<!\d)([3579])\s*[-–]\s*(4|6|8|10)\s*[岁歲]/u', $message, $age) && (int)$age[2] === (int)$age[1] + 1)
        return $age[1] . '-' . $age[2] . 'Y';
    return '';
}

function assistant_kids_audience(string $message): string
{
    $boys = preg_match('/\bboys?\b|男童|\b(?:budak|kanak-kanak|kids)\s+(?:men|lelaki)\b/iu', $message);
    $girls = preg_match('/\bgirls?\b|女童|\b(?:budak|kanak-kanak|kids)\s+(?:women|perempuan)\b/iu', $message);
    return $boys === $girls ? '' : ($boys ? 'Boys' : 'Girls');
}
