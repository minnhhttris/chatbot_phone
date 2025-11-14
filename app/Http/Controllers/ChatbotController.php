<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session; // Import Session facade

class ChatbotController extends Controller
{
    protected $apiKey;
    protected $products;

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY');
        $productsPath = storage_path('app/data/products.json');
        if (File::exists($productsPath)) {
            $this->products = json_decode(File::get($productsPath), true);
        } else {
            $this->products = [];
            Log::warning('products.json file not found at: ' . $productsPath);
        }
    }

    public function index()
    {
        Session::forget('conversation_history');
        return view('chatbot');
    }

    public function sendMessage(Request $request)
    {
        $userMessage = $request->input('message');

        // Lấy lịch sử trò chuyện từ session
        $conversationHistory = Session::get('conversation_history', []);

        // Thêm tin nhắn hiện tại của người dùng vào lịch sử
        $conversationHistory[] = ['role' => 'user', 'text' => $userMessage];

        // Lấy phản hồi từ Gemini
        $botResponse = $this->getGeminiResponse($userMessage, $conversationHistory);

        // Thêm phản hồi của bot vào lịch sử
        $conversationHistory[] = ['role' => 'bot', 'text' => $botResponse];

        // Lưu lại lịch sử trò chuyện vào session
        Session::put('conversation_history', $conversationHistory);

        return response()->json(['reply' => $botResponse]);
    }


    private function getGeminiResponse($userMessage, $currentConversationHistory = [])
    {
        $client = new Client();
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $this->apiKey;

        // === Cải tiến: Tìm kiếm sản phẩm liên quan ===
        $keywords = $this->extractKeywords($userMessage);
        $relevantProducts = $this->findRelevantProducts($keywords);
        $productsData = json_encode($relevantProducts, JSON_UNESCAPED_UNICODE);

        $systemPrompt = "Bạn là một chatbot tư vấn điện thoại. Dưới đây là danh sách CÁC SẢN PHẨM ĐIỆN THOẠI CÓ LIÊN QUAN:
" . (empty($relevantProducts) ? "Không tìm thấy sản phẩm liên quan trong cơ sở dữ liệu." : $productsData) . "

Dựa trên thông tin này và cuộc trò chuyện với người dùng, hãy tư vấn một cách hữu ích và thân thiện.
Nếu người dùng hỏi về một sản phẩm cụ thể, hãy cung cấp thông tin chi tiết (tên, thương hiệu, giá, mô tả, link).
Nếu người dùng hỏi chung chung, hãy giới thiệu một vài sản phẩm nổi bật từ danh sách liên quan hoặc hỏi thêm để hiểu nhu cầu của họ.
Nếu không tìm thấy sản phẩm trong danh sách liên quan, hãy thông báo và gợi ý các sản phẩm khác từ danh mục chung nếu có, hoặc hỏi lại người dùng.
Luôn trả lời bằng tiếng Việt.
";

        $contents = [];
        // Thêm hệ thống prompt ban đầu
        $contents[] = [
            'parts' => [
                ['text' => $systemPrompt]
            ]
        ];

        foreach ($currentConversationHistory as $turn) {
            if ($turn['role'] === 'user') {
                $contents[] = ['parts' => [['text' => $turn['text']]]];
            } elseif ($turn['role'] === 'bot') {
                // Đối với Gemini, vai trò của bot thường là 'model'
                $contents[] = ['parts' => [['text' => $turn['text']]]];
            }
        }


        try {
            $response = $client->post($url, [
                'json' => [
                    'contents' => $contents
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Xin lỗi, tôi không hiểu bạn đang nói gì.';
        } catch (ClientException $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            $responseBody = $e->getResponse()->getBody(true);
            Log::error("Gemini API Client Error ({$statusCode}): " . $responseBody);
            return 'Rất tiếc, có vấn đề với yêu cầu của bạn. Vui lòng kiểm tra lại thông tin hoặc thử lại sau.';
        } catch (ServerException $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            $responseBody = $e->getResponse()->getBody(true);
            $errorData = json_decode($responseBody, true);

            if ($statusCode === 503 && isset($errorData['error']['message']) && strpos($errorData['error']['message'], 'The model is overloaded') !== false) {
                Log::warning("Gemini API Overloaded: " . $responseBody);
                return 'Rất tiếc, dịch vụ tư vấn đang bận. Vui lòng thử lại sau ít phút.';
            }

            Log::error("Gemini API Server Error ({$statusCode}): " . $responseBody);
            return 'Rất tiếc, dịch vụ tư vấn đang gặp sự cố. Vui lòng thử lại sau.';
        } catch (ConnectException $e) {
            Log::error("Network/Connection Error to Gemini API: " . $e->getMessage());
            return 'Rất tiếc, không thể kết nối đến dịch vụ tư vấn. Vui lòng kiểm tra kết nối internet của bạn.';
        } catch (\Exception $e) {
            Log::error("Unhandled error in Gemini API call: " . $e->getMessage());
            return 'Rất tiếc, có lỗi xảy ra. Vui lòng thử lại sau.';
        }
    }

    private function extractKeywords($message)
    {
        $message = mb_strtolower($message, 'UTF-8');
        $message = preg_replace('/[^\p{L}\p{N}\s]/u', '', $message);

        $words = explode(' ', $message);
        $keywords = [];

        $stopwords = [
            'tôi',
            'muốn',
            'tìm',
            'kiếm',
            'về',
            'điện',
            'thoại',
            'nào',
            'có',
            'gì',
            'là',
            'một',
            'cái',
            'dòng',
            'cho',
            'xin',
            'vui',
            'lòng',
            'sản',
            'phẩm',
            'gì',
            'giá',
            'bao',
            'nhiêu',
            'mấy',
            'loại',
            'thương',
            'hiệu',
            'miêu',
            'tả',
            'link',
            'và',
            'hay',
            'nhưng',
            'không',
            'với',
            'cũng',
            'để',
            'mà',
            'tuy nhiên',
            'như',
            'các',
            'của',
            'trong',
            'ra',
            'vào',
            'lên',
            'xuống',
            'trước',
            'sau'
        ];

        foreach ($words as $word) {
            $word = trim($word);
            if (!empty($word) && mb_strlen($word, 'UTF-8') > 2 && !in_array($word, $stopwords)) {
                $keywords[] = $word;
            }
        }
        return array_unique($keywords);
    }

    private function findRelevantProducts($keywords)
    {
        $relevantProducts = [];
        if (empty($keywords)) {
            return array_slice($this->products, 0, 3);
        }

        foreach ($this->products as $product) {
            $matched = false;
            foreach ($keywords as $keyword) {
                if (
                    stripos($product['name'], $keyword) !== false ||
                    stripos($product['brand'], $keyword) !== false ||
                    stripos($product['description'], $keyword) !== false
                ) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $relevantProducts[] = $product;
            }
        }
        return $relevantProducts;
    }
}
