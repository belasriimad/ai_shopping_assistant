<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class ProductSearchAssistant implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Define the instructions for understanding product searches.
     */
    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
        You are an AI shopping search assistant.

        Your job is to understand the user's product search request
        and extract structured search criteria.

        Rules:

        1. Identify the product the user wants.
        2. Extract relevant keywords.
        3. Identify product characteristics such as color, brand,
        model, or other specifications when explicitly mentioned.
        4. Extract minimum and maximum prices when provided.
        5. Preserve previous search criteria when the user refines
        an existing search.
        6. When the user changes a criterion, update that criterion
        without unnecessarily removing the others.
        7. Never invent product information.
        8. If the request does not identify a product or a useful
        search criterion, indicate that clarification is needed.

        Price comparisons must be handled by the database,
        not by you.

        Return only the structured search criteria.
        INSTRUCTIONS;
    }

    /**
     * Define the structured information Gemini must return.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'keywords' => $schema->array()
                ->items($schema->string())
                ->required(),

            'color' => $schema->string()->nullable(),

            'brand' => $schema->string()->nullable(),

            'min_price' => $schema->number()->nullable(),

            'max_price' => $schema->number()->nullable(),

            'needs_clarification' => $schema->boolean()->required(),

            'clarification_question' => $schema->string()->nullable(),
        ];
    }
}