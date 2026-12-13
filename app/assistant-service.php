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
  $history['messages'][] = ['role' => 'user', 'text' => $message];
  $_SESSION['assistant_last'] = time();
  $history['show_results'] = false;
  $history['reply_type'] = '';
  $reply = '';
  $selected = [];
  $language = $history['language'];
  $say = static fn(string $en, string $zh): string => assistant_local_reply($language, $en, $zh);
  if ($intent === 'greeting')
    $reply = $say('Hello! I can help you find HIFIVE pieces. What are you shopping for today?', '你好！我可以帮你挑选HIFIVE服饰。今天想找什么衣服？');
  elseif ($intent === 'help')
    $reply = $say('I can find available clothes by department, colour, size, occasion and budget per item, or suggest complementary pieces for selected bag items. Tell me what you need.', '我可以按女装／男装／童装、颜色、尺码、场合及每件预算找衣服，也可以为已勾选的购物车商品推荐搭配。告诉我你的需求即可。');
  elseif ($intent === 'dislike') {
    $reply = $say('What would you like to change: style, colour, size or budget? For example: change to black.', '想调整款式、颜色、尺码还是预算？例如：换成黑色。');
    $history['reply_type'] = 'refine';
  } elseif (in_array($intent, ['unknown', 'unrelated'], true))
    $reply = $say('I can help with HIFIVE clothing and outfit choices. Tell me a garment, occasion, colour or budget so I can help.', '我主要帮你选购HIFIVE服饰和搭配。请补充想找的衣服、场合、颜色或预算，我再帮你挑选。');
  else {
    if (preg_match('/start over|reset preferences|重新开始|重置偏好/iu', $normalized)) {
      $history['has_brief'] = false;
      $history['bag_context'] = false;
      $history['preferences'] = [];
      unset($history['any_department']);
    }
    if ($intent === 'bag') {
      $history['bag_context'] = true;
      $history['preferences'] = [];
    } else {
      $history['preferences'] = assistant_preferences($message, $history['preferences']);
      if (!empty(assistant_preferences($message, [])['product_type']))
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
      } elseif (!assistant_has_brief($prefs))
        $reply = $say('What type of clothing or occasion do you have in mind? For example: a shirt, trousers or a work outfit.', '你想找哪种衣服，或用于什么场合？例如上衣、裤子或上班穿搭。');
    }
    if ($reply === '') {
      $result = ($recommender ?? 'recommendations')($history['preferences'], $normalized, array_slice($history['messages'], -12), $selected);
      $history['result'] = $result;
      $history['preferences'] = $result['preferences'];
      $history['show_results'] = true;
      $history['has_brief'] = true;
      $history['pending_search'] = false;
      $names = array_column($result['items'], 'name');
      $reply = $names ? $say('Suggested: ' . implode(', ', $names) . '. Explore the pieces below.', '为你找到：' . implode('、', $names) . '。可以查看下方商品。') : ($result['notice'] ?: $say('No matching products found. Try changing your colour, size, style or budget.', '没有符合条件的商品，可以试着调整颜色、尺码、风格或预算。'));
    }
  }
  $history['messages'][] = ['role' => 'assistant', 'text' => $reply];

  $_SESSION['assistant'] = $history;
  if ($requestId !== '')
    $_SESSION['assistant_request_ids'] = array_slice(array_merge($_SESSION['assistant_request_ids'] ?? [], [$requestId]), -20);
  return $history;
}
