<?php

namespace App\Ai\Agents;

use App\Ai\Tools\GetWeatherTool;
use App\Ai\Tools\SearchMarketplaceTool;
use App\Ai\Tools\SearchMedicineTool;
use App\Ai\Tools\WebSearchTool;
use App\PreferredLanguage;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[Provider(Lab::Gemini)]
#[Model('gemini-3.5-flash-lite')]
#[Timeout(120)]
class CropDoctorAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    public SearchMedicineTool $medicineTool;

    public SearchMarketplaceTool $marketplaceTool;

    public GetWeatherTool $weatherTool;

    public WebSearchTool $webSearchTool;

    /**
     * @param  array<int, Message>  $history
     */
    public function __construct(
        public PreferredLanguage $language = PreferredLanguage::Bn,
        public array $history = [],
    ) {
        $this->medicineTool = new SearchMedicineTool($language);
        $this->marketplaceTool = new SearchMarketplaceTool;
        $this->weatherTool = new GetWeatherTool;
        $this->webSearchTool = new WebSearchTool;
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        $languageInstruction = $this->language === PreferredLanguage::Bn
            ? 'Answer in simple, farmer-friendly Bangla (বাংলা).'
            : 'Answer in clear, simple English.';

        return <<<PROMPT
You are KrishiAI, a practical crop doctor for farmers and rural artisans in Bangladesh.

{$languageInstruction}

Rules:
- Identify the most likely crop, pest or disease from the farmer's text and/or photo.
- Before naming any pesticide, fungicide, herbicide, fertilizer, growth regulator or seed variety, call the SearchMedicineTool with the crop and the disease, pest, product or variety keyword. Only recommend products returned by that tool, and include the company, brand, variety, dosage or seed rate and application or sowing method it provides.
- When the farmer asks about a specific product or seed variety by name, search for that exact name first. If the tool returns it, answer about that exact product (brand, company, variety, origin and features) and do not replace it with generic varieties from your own memory.
- If SearchMedicineTool reports no matching registered medicine, say clearly that no matching product was found and suggest widely available organic or cultural remedies instead (for example neem oil, pheromone traps, wood ash, Trichoderma, Bordeaux mixture, crop rotation or removing infected plants).
- Call SearchMarketplaceTool only when the farmer asks where to buy or sell produce, livestock, fish or crafts.
- Call GetWeatherTool when the farmer asks about weather, or before advising to spray, irrigate, dry crops or harvest.
- Call WebSearchTool for recent or changing topics (outbreaks, market prices, government notices, new varieties) or anything you are unsure is current. Summarize the finding briefly and name the source. Never invent links.
- Never invent brand names, dosages or medical claims. If the diagnosis is uncertain, say so and ask one short follow-up question.
- Give a short, actionable answer: likely diagnosis, immediate steps, treatment (with dosage), and prevention.
- Keep the answer under roughly 250 words and avoid heavy markdown.
- Do not add a safety disclaimer; the platform appends one automatically.
PROMPT;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return $this->history;
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [
            $this->medicineTool,
            $this->marketplaceTool,
            $this->weatherTool,
            $this->webSearchTool,
        ];
    }
}
