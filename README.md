# Ender Session

`ender/session` provides `SessionManager`, `Session`, `SessionStorageInterface`, `InMemorySessionStorage` and `FileSessionStorage` without Symfony or Twig.

The default opaque 256-bit cookie identifier is cryptographically random and compatible with GsId format N; it is a **secret session credential**, distinct from a business/entity ID. The standard Ender bundle supplies its own GsId-backed generator. Custom generators and validators must be configured as a pair. Call `Regenerate()` after login/privilege elevation and `Invalidate()` on logout.

File storage is single-host, is not a distributed store and **does not guarantee atomic concurrent read/modify/write**. Use a properly locked shared store for production multi-worker scenarios. Never store passwords or secrets in session data. Data is JSON serialized, never unserialized.

Flash/FlashBag conserve des messages regroupés par type dans la session. Add ajoute une valeur compatible JSON, Peek consulte sans consommer, Get consomme le type demandé ou tous les types. SessionManager et son backend existant assurent la persistance ; aucun état global PHP n'est utilisé. Un stockage durable est nécessaire entre deux noyaux/requêtes. Voir [les contrôleurs](../Php-Ender-Documentation/CONTROLLERS.md).
