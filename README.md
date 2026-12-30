# TelMore

Rule-based morphological generator for Telugu nouns and verbs, by Madhavi
Ganapathiraju and Lori Levin (2006). This is the original Perl engine behind a
restored website and a JSON API, at `/TelMore/`.

Deployment and maintenance are in [RUNBOOK.md](RUNBOOK.md). To run it locally:

```sh
docker compose up -d --build
python3 tests/smoke.py http://127.0.0.1:52025/
```

## Files

```
Dockerfile, docker-compose.yml   the container
docker/                          its web server and PHP settings
deploy/                          the host nginx's lines for /TelMore/
common.php                       validation, and running the Perl engine
extensions.php                   experimental Telugu script and tags
engine/                          Perl wrapper and the four original libraries
public/                          the only files served
  index.php                      website
  api.php                        JSON endpoint
  api.html, openapi.json         API documentation
  batch.php                      batch generation and export
  examples.tsv                   generated example data
  TelMore.pdf                    original publication
  original-source.zip            original source, a public download on purpose
  LICENSE                        GPL v3
research/                        optional offline tools, not deployed
tests/                           smoke test
```

The other `.pl` files and `run_nouns.csh` are the original 2006 command-line and
CGI scripts, kept for reference. They need the libraries' folder on Perl's path:
`perl -Iengine find_plural.pl words.txt plurals.txt`. `index.html`, `params.json` and `stylesheets/` are
the project's GitHub Pages site.

## API

GET /TelMore/api.php?mode=noun&word=puli&class=3 or /TelMore/api.php?mode=verb&word=vinut%27a. See /TelMore/api.html. JSON fields mode, word, transliteration, class, rows; each row has key, label, forms array. HTTP 400 invalid input, 405 non-GET, 500 engine failure. No authentication or cross-origin browser permission. Batch POST is available (maximum ten items). Use URL encoding and modest sequential requests. Public API retains original Roman transliteration and accepts experimental Telugu script. No automatic noun classification. API v1 is documented at api.php; do not silently change response schema.

## Scientific limitations

Four original Perl libraries retained unchanged. Class 3.7 excluded (conflicting legacy implementation). Verb classification unchanged from previous restored wrapper. Original Roman transliteration and labels retained. Experimental subset conversion and partial UniMorph mappings are not linguistically validated. Legacy batch script included for reference only; its input and output datasets are absent. Smoke tests check execution and API behavior, not linguistic accuracy. No claim of comprehensive linguistic validation.

## Experimental extensions

Roman forms and original keys are authoritative; Unicode is a limited Om approximation, unsupported symbols return null on output or HTTP 400 on input. Some supported sequences are ambiguous (e.g. vowel sequences, nasal spellings); no claim of lossless conversion. Tags are partial label-based mappings, not validated UniMorph data; do not use as gold standard. Original noun class selection remains mandatory. Batch requests accept at most 10 items and 16 KiB; larger datasets should be processed offline in small sequential batches. Batch calls may take up to 50 seconds.

## Optional research tools

From repository root, on a research workstation with Python 3.10+:
```sh
python3 research/benchmark.py build https://YOUR-HOST/TelMore/ research/lemmas.jsonl prompts.jsonl
# Collect model answers separately, without exposing accepted answers to the model.
# predictions.jsonl: one JSON object per line, e.g. {"id":"0:accPlNeut","prediction":"pululanu"}
python3 research/benchmark.py score prompts.jsonl predictions.jsonl
```
This measures exact agreement with generator output, not linguistic accuracy. The sample lemmas are demonstrations, not a benchmark corpus. The optional MCP adapter is a local stdio tool, not a public MCP endpoint. To try it on a research workstation: create a Python virtual environment, install research/requirements-mcp.txt, set TELMORE_URL to the deployed base URL and configure your MCP client to launch that environment's Python with the absolute path to research/mcp_server.py. No MCP setup or model credentials are required for deployment. MCP runtime was not tested here.
