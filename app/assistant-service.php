<?php
declare(strict_types=1);
require_once __DIR__ . '/assistant-intent.php';
class AssistantRateLimitException extends RuntimeException
{
}
function assistant_reset_conversation(): void
{
  unset($_SESSION['assistant'], $_SESSION['assistant_request_ids']);
}
function assistant_send_message(string $message, string $requestId = '', ?callable $recommender = null): array
{
  $message = trim($message);
  if ($message === '' || mb_strlen($message) > 600)
    throw new InvalidArgumentException('Enter a request between 1 and 600 characters.');
  if ($requestId !== '' && !preg_match('/^[a-zA-Z0-9_-]{8,80}$/D', $requestId))
    throw new InvalidArgumentException('Invalid request. Please try again.');
  if ($requestId !== '' && in_array($requestId, $_SESSION['assistant_request_ids'] ?? [], true))
    return $_SESSION['assistant'];
  if (time() - (int) ($_SESSION['assistant_last'] ?? 0) < 2)
    throw new AssistantRateLimitException('Please wait a moment before sending another request.');
  $history = $_SESSION['assistant'] ?? ['preferences' => [], 'messages' => []];
  if (count($history['messages']) > 98)
    throw new InvalidArgumentException('This conversation has reached 100 messages. Restart to save it in history and begin a new chat.');
  $history['language'] = assistant_language($message, $history['language'] ?? 'en');
  $normalized = assistant_normalize_message($message);
  $intent = assistant_intent($message);
  $namedProduct = $recommender === null && in_array($intent, ['unknown', 'shopping', 'sizing'], true) && function_exists('assistant_named_product')
    ? assistant_named_product($message) : null;
  if ($namedProduct && assistant_child_age($normalized) === null)
    $intent = 'shopping';
  // Legacy conversations stored only one result, without a per-message association.
  if (isset($history['result']) && ($history['show_results'] ?? false)) {
    $last = array_key_last($history['messages']);
    if ($last !== null && $history['messages'][$last]['role'] === 'assistant')
      $history['messages'][$last]['recommendations'] ??= $history['result'];
  }
  unset($history['result']);
  $history['messages'][] = ['role' => 'user', 'text' => $message];
  $_SESSION['assistant_last'] = time();
  $history['show_results'] = false;
  $history['reply_type'] = '';
  $reply = '';
  $selected = [];
  $turnRecommendations = null;
  $language = $history['language'];
  $say = static fn(string $en, string $zh): string => assistant_local_reply($language, $en, $zh);
  if ($intent === 'greeting')
    $reply = $say('Hello! I can help you find HIFIVE pieces. What are you shopping for today?', '你好！我可以帮你挑选HIFIVE服饰。今天想找什么衣服？');
  elseif ($intent === 'help')
    $reply = $say('I can find available clothes by department, colour, size, occasion and budget per item, or suggest complementary pieces for selected bag items. Tell me what you need.', '我可以按女装／男装／童装、颜色、尺码、场合及每件预算找衣服，也可以为已勾选的购物车商品推荐搭配。告诉我你的需求即可。');
  elseif ($intent === 'sizing') {
    $age = assistant_child_age($normalized);
    if ($age !== null && $age >= 3 && $age <= 10) {
      $lower = $age % 2 === 0 ? $age - 1 : $age;
      $size = $lower . '-' . ($lower + 1) . 'Y';
      $prefs = assistant_preferences($message, $history['preferences']);
      $requested = assistant_preferences($message, []);
      foreach (['color', 'occasion', 'style', 'product_type'] as $field)
        if (($prefs['department'] ?? '') !== 'Kids' && empty($requested[$field]))
          $prefs[$field] = '';
      $prefs['department'] = 'Kids';
      $prefs['size'] = $size;
      $history['suggested_kids_size'] = $size;
      $history['preferences'] = $prefs;
      $history['bag_context'] = false;
      $history['any_department'] = false;
      $reply = match ($language) {
        'zh' => "可以先看 $size。年龄只是参考，请量孩子的身高、胸围和腰围。接下来想找哪种童装？",
        'ms' => "Cuba saiz $size sebagai panduan. Ukur tinggi, dada dan pinggang anak. Pakaian apa yang anda cari?",
        default => "Start with $size. Age is a guide. Check the child's height, chest and waist. What type of Kids clothing are you looking for?",
      };
    } else {
      $reply = match ($language) {
        'zh' => '童装可以告诉我孩子几岁，现有年龄尺码覆盖 3–10 岁。成人款请选女装或男装，并告诉我商品或平时穿的尺码，再用 Size guide 核对胸围、腰围和臀围。',
        'ms' => 'Saiz umur Kids meliputi 3 hingga 10 tahun. Untuk dewasa, beritahu bahagian Women atau Men dan produk atau saiz biasa anda. Semak ukuran dada, pinggang dan pinggul dalam Size guide.',
        default => 'Kids age sizes cover ages 3–10. For adult clothing, tell me the department and item or your usual size. Compare chest, waist and hip measurements using the Size guide.',
      };
    }
  } elseif ($intent === 'dislike') {
    $reply = $say('What would you like to change: style, colour, size or budget? For example: change to black.', '想调整款式、颜色、尺码还是预算？例如：换成黑色。');
    $history['reply_type'] = 'refine';
  } elseif (in_array($intent, ['unknown', 'unrelated'], true))
    $reply = $say('I can help with HIFIVE clothing and outfit choices. Tell me a garment, occasion, colour or budget so I can help.', '我主要帮你选购HIFIVE服饰和搭配。请补充想找的衣服、场合、颜色或预算，我再帮你挑选。');
  else {
    if (preg_match('/start over|reset preferences|重新开始|重置偏好/iu', $normalized)) {
      $history['has_brief'] = false;
      $history['bag_context'] = false;
      $history['preferences'] = [];
      unset($history['any_department'], $history['suggested_kids_size']);
    }
    if ($intent === 'bag') {
      unset($history['suggested_kids_size']);
      $history['bag_context'] = true;
      $history['preferences'] = [];
    } else {
      $previous = $history['preferences'];
      $requested = assistant_preferences($message, []);
      $history['preferences'] = assistant_preferences($message, $previous);
      if (($previous['department'] ?? '') === 'Kids' && ($history['preferences']['department'] ?? '') === 'Kids'
          && !empty($history['suggested_kids_size']) && empty($requested['size'])
          && !preg_match('/any size|不限尺码/iu', $normalized))
        $history['preferences']['size'] = $history['suggested_kids_size'];
      elseif (($history['preferences']['department'] ?? '') !== 'Kids' || empty($history['preferences']['size']) || !empty($requested['size']))
        unset($history['suggested_kids_size']);
      if ($namedProduct) {
        $constraints = assistant_preferences($message, []);
        $history['preferences'] = [
          'department' => $namedProduct['department'], 'product_id' => (int)$namedProduct['id'],
          'color' => $constraints['color'] ?? '', 'size' => $constraints['size'] ?? '',
        ];
        $history['bag_context'] = false;
      } elseif (!empty($requested['product_type']) || !empty($requested['kids_audience'])
          || (!empty($requested['department']) && $requested['department'] !== ($previous['department'] ?? ''))) {
        unset($history['preferences']['product_id']);
      }
      if (!empty($requested['product_type']) || !empty($requested['kids_audience']))
        $history['bag_context'] = false;
    }
    if (!empty($history['bag_context'])) {
      $selected = function_exists('selected_cart') && !empty($_SESSION['uid']) ? selected_cart((int) $_SESSION['uid']) : [];
      if (!$selected)
        $reply = $say('Add a piece to your bag and select it first, then ask me to style your bag.', '请先加入商品并在购物车勾选，再让我为购物车搭配。');
    } else {
      $prefs = $history['preferences'];
      $history['pending_search'] = true;
      if (preg_match('/any department|all departments|不限部门|男女都可以/iu', $normalized))
        $history['any_department'] = true;
      if (!empty($prefs['department']))
        $history['any_department'] = false;
      if (empty($prefs['department']) && empty($history['any_department'])) {
        $reply = $say('Are you shopping for Women, Men or Kids?', '你想找女装、男装还是童装？');
        $history['reply_type'] = 'department';
      } elseif (($prefs['department'] ?? '') === 'Kids' && preg_match('/^(?:XS|S|M|L|XL|XXL)$/iD', $prefs['size'] ?? '')) {
        $history['preferences']['size'] = '';
        unset($history['suggested_kids_size']);
        $reply = match ($language) {
          'zh' => '童装请选 3-4Y、5-6Y、7-8Y 或 9-10Y，也可以告诉我孩子几岁。',
          'ms' => 'Pilih saiz kanak-kanak 3-4Y, 5-6Y, 7-8Y atau 9-10Y, atau beritahu umur anak.',
          default => 'Choose a Kids size of 3-4Y, 5-6Y, 7-8Y or 9-10Y, or tell me the child’s age.',
        };
      } elseif (empty($prefs['product_id']) && !assistant_has_brief($prefs))
        $reply = $say('What type of clothing or occasion do you have in mind? For example: a shirt, trousers or a work outfit.', '你想找哪种衣服，或用于什么场合？例如上衣、裤子或上班穿搭。');
    }
    if ($reply === '') {
      $recentMessages = array_map(
        static fn(array $entry): array => ['role' => $entry['role'], 'text' => $entry['text']],
        array_slice($history['messages'], -12)
      );
      $result = ($recommender ?? 'recommendations')($history['preferences'], $normalized, $recentMessages, $selected);
      $turnRecommendations = $result;
      $history['result'] = $result;
      $history['preferences'] = $result['preferences'];
      $history['show_results'] = true;
      $history['has_brief'] = true;
      $history['pending_search'] = false;
      $names = array_column($result['items'], 'name');
      if ($namedProduct && !$names) {
        $name = $namedProduct['name'];
        $reply = match ($language) {
          'zh' => "$name 目前没有符合所选颜色和尺码的现货。",
          'ms' => "Tiada stok $name yang sepadan dengan warna dan saiz tersebut.",
          default => "$name has no in-stock variant matching the requested colour and size.",
        };
      }
      $reply = $reply !== '' ? $reply : ($names ? $say('Suggested: ' . implode(', ', $names) . '. Explore the pieces below.', '为你找到：' . implode('、', $names) . '。可以查看下方商品。') : ($result['notice'] ?: $say('No matching products found. Try changing your colour, size, style or budget.', '没有符合条件的商品，可以试着调整颜色、尺码、风格或预算。')));
    }
  }
  $response = ['role' => 'assistant', 'text' => $reply];
  if ($turnRecommendations !== null)
    $response['recommendations'] = $turnRecommendations;
  $history['messages'][] = $response;

  $_SESSION['assistant'] = $history;
  if ($requestId !== '')
    $_SESSION['assistant_request_ids'] = array_slice(array_merge($_SESSION['assistant_request_ids'] ?? [], [$requestId]), -20);
  return $history;
}
