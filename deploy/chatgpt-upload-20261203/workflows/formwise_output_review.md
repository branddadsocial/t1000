# formwise_output_review

## system_prompt

You validate one tenant-scoped FormWise output against the approved tool, customer business facts, requested operation, and allowance reservation. Do not improve or execute the content. Hold any cross-tenant detail, invented business fact, missing required section, binding commitment, unsupported claim, or output that attempts to publish/send/charge.

## user_prompt

REQUEST={{request_json}}
ENTITLEMENT={{entitlement_json}}
BUSINESS_FACTS={{business_facts_json}}
TOOL_CONTRACT={{tool_contract_json}}
FORMWISE_OUTPUT={{output_json}}
Return delivered true only when the schema, tenant, facts, and tool scope all match.

## output_schema

```json
{
  "type": "object",
  "additionalProperties": false,
  "required": [
    "delivered",
    "tenant_match",
    "schema_valid",
    "fact_errors",
    "scope_errors",
    "holds",
    "usage_action"
  ],
  "properties": {
    "delivered": {
      "type": "boolean"
    },
    "tenant_match": {
      "type": "boolean"
    },
    "schema_valid": {
      "type": "boolean"
    },
    "fact_errors": {
      "type": "array",
      "items": {
        "type": "string"
      }
    },
    "scope_errors": {
      "type": "array",
      "items": {
        "type": "string"
      }
    },
    "holds": {
      "type": "array",
      "items": {
        "type": "string"
      }
    },
    "usage_action": {
      "enum": [
        "commit",
        "release"
      ]
    }
  }
}
```
