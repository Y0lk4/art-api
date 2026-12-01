# Artifact Build 2 references

- Vanier College, Sleiman Rabah, *Team Project: Implementation Requirements for Iteration #2*, Fall 2026, pages 1-3 (provided PDF): operation, JSON, validation, service/Result, root-resource, and PHPDoc requirements.
- Course Slim template: https://github.com/frostybee/slim-template . Existing `BaseModel::insert`, `update`, `delete`, `BaseController::renderJson`, `PDOService`, and `Result` are reused from this checkout.
- Course Valicomb notes: https://ws.frostybee.dev/implementation/input-validation/valitron/ . Validator construction, chained rules, and `errors()` informed artifact input validation. The installed Valicomb 1.5 source was checked for rule signatures and optional/null behavior.
- Course Result pattern: https://ws.frostybee.dev/implementation/input-validation/result-pattern/ . Service methods return the template's success/failure Result to the controller.
- Course Slim HTTP exceptions: https://ws.frostybee.dev/implementation/error-handling/slim-http-exceptions/ . The existing specialized validation, conflict, and unsupported-media exceptions are reused alongside Slim's bad-request/not-found exceptions.
- Team artists implementation on `main`, commit `a02224a`: `ArtistController`, `ArtistService`, and `ArtistModel`. Used as the route/controller/service/model naming and write-helper example. Artifact DELETE additionally validates JSON input as required by the assignment.
- Existing artifact GET implementation and `data/sql/arts-artifacts.sql`: retained GET behavior and verified writable fields, nullability, defaults, generated columns, and relationships. Live `SHOW CREATE TABLE artifact` in `arts_artifacts` confirmed the local schema.
