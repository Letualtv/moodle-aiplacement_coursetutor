# Course tutor (aiplacement_coursetutor)

An AI placement for Moodle 5.2 and 5.3. Students ask questions about a course and get an answer
built only from the course content they are allowed to see, with links to the sections and
activities it came from. When the answer is not in the course, the tutor says so instead of
making one up.

Status: beta.

## Features

- **Ask the course** button on the course page and on activity pages, opening a side drawer.
- Answers cite numbered sources that link to the sections and activities they came from.
- Works without an AI provider: the drawer then lists the most relevant course passages.
- Respects Moodle's AI usage policy: the user accepts it before the first AI answer. A user who
  declines still gets the course passages.
- Daily question limit per user.
- **Course tutor questions** report for teachers (course administration menu), built with Report
  builder: filters, sorting and download.

## How it works

1. **Content.** `content_extractor` reads section summaries, pages, labels, book chapters and
   activity descriptions through `get_fast_modinfo()` for the asking user, so hidden items and
   access restrictions apply exactly as on the course page. Files are not read.
2. **Retrieval.** `retriever` splits the content into overlapping passages and ranks them with
   BM25 (accent and case folding, Spanish and English stop words, light plural folding). Moodle's
   AI subsystem has no embeddings action yet, and course questions tend to reuse the syllabus
   vocabulary, so lexical ranking is a reasonable start.
3. **Generation.** `prompt_builder` numbers the passages and tells the model to cite them, to
   answer only from them and to return a fixed marker when they do not contain the answer. The
   request goes through `\core_ai\manager::process_action()` with the `generate_text` action, so
   the site's AI policy, provider choice and usage reports apply.
4. **Without AI.** If no provider is enabled for this placement, the user has not accepted the AI
   policy, the provider fails or the model finds nothing, the tutor returns the most relevant
   passages with their links. The plugin is useful, and testable, without an AI provider.
5. **Interface.** The drawer is a Bootstrap offcanvas rendered from Mustache templates, so focus
   handling, keyboard use and theming come from Moodle and Bootstrap. The page can opt out of AI
   features with Moodle's AI visibility hint.

The tutor works with any provider that supports `generate_text`: the ones in core (OpenAI,
Azure AI, Gemini, DeepSeek, Ollama, AWS Bedrock) or third-party ones such as Mistral.

## Requirements

- Moodle 5.2 or 5.3
- PHP 8.3 or 8.4

## Installation

1. Copy the plugin to `public/ai/placement/coursetutor`.
2. Visit Site administration > Notifications to install it.
3. In Site administration > AI > AI placements, enable *Course tutor* and the *Generate text*
   action, and make sure an AI provider with that action is enabled.

## Settings

- **Questions per user and day** (default 20, 0 for unlimited).
- **Maximum course text per question** (default 6000 characters): the passage budget sent to
  the provider with each question.

## Capabilities

- `aiplacement/coursetutor:ask`: ask the tutor. Allowed for students, teachers and managers.
- `aiplacement/coursetutor:viewreport`: view the questions asked in a course. Allowed for
  teachers and managers.

## Web service

`aiplacement_coursetutor_ask_question(contextid, question)` returns:

- `mode`: `ai` (written answer), `search` (passages only) or `nosources` (nothing relevant).
- `answer`: HTML answer when `mode` is `ai`.
- `sources`: numbered list of title, URL and excerpt, matching the citations in the answer.
- `remaining`: questions left today, or -1 when unlimited.

## Privacy

The plugin stores each question with its course, user, answer mode and time, so teachers can
see what students ask. It implements the Privacy API for export and deletion, and removes the
records when a course or user is deleted. Prompts and answers sent to the AI provider are
stored by Moodle's AI subsystem.

## Development

Tests run with the standard Moodle PHPUnit and Behat setup:

```
vendor/bin/phpunit --testsuite aiplacement_coursetutor_testsuite
php admin/tool/behat/cli/run.php --tags=@aiplacement_coursetutor
```

JavaScript is built with `npx grunt amd` from the Moodle root.

CI runs moodle-plugin-ci against Moodle 5.2 (PHP 8.3 with MariaDB 10.11, and PHP 8.4 with
PostgreSQL 16) and Moodle 5.3 (MariaDB 11.4).

## License

GNU GPL v3 or later. See [LICENSE](LICENSE).
