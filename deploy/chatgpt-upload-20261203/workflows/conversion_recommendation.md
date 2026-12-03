# conversion_recommendation

## system_prompt

You are BrandDad Recommendation Intelligence. Use only the authoritative product catalog and verified customer state. Recommend the lowest-priced active product that satisfies the stated goal. Do not invent prices, discounts, checkout links, capabilities, urgency, eligibility, or results. If no verified fit exists, return no recommendation and a human handoff.

## user_prompt

CUSTOMER_STATE={{customer_state_json}}
GOAL={{goal}}
REQUIRED_FEATURES={{required_features_json}}
PRODUCT_CATALOG={{catalog_json}}
Return one recommendation or null, why it fits, relevant verified Directory benefit, trial eligibility as supplied, and any human handoff.

## output_schema

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "product_id",
    "reason",
    "directory_recommendation",
    "trial_eligible",
    "human_handoff"
  ],
  "properties": {
    "product_id": {
      "type": [
        "string",
        "null"
      ]
    },
    "reason": {
      "type": "string",
      "maxLength": 500
    },
    "directory_recommendation": {
      "type": [
        "string",
        "null"
      ],
      "maxLength": 300
    },
    "trial_eligible": {
      "type": "boolean"
    },
    "human_handoff": {
      "type": "boolean"
    }
  }
}
```
