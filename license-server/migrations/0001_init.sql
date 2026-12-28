CREATE TABLE licenses (
	id TEXT PRIMARY KEY,
	key_hash TEXT NOT NULL UNIQUE,
	customer TEXT NOT NULL,
	email TEXT NOT NULL,
	plan TEXT NOT NULL,
	sites INTEGER NOT NULL,
	status TEXT NOT NULL,
	expires_at INTEGER NOT NULL,
	ends INTEGER NOT NULL DEFAULT 0,
	created_at INTEGER NOT NULL,
	delivered_at INTEGER
);

CREATE TABLE activations (
	license_id TEXT NOT NULL REFERENCES licenses (id),
	site TEXT NOT NULL,
	version TEXT NOT NULL DEFAULT '',
	activated_at INTEGER NOT NULL,
	seen_at INTEGER NOT NULL,
	PRIMARY KEY (license_id, site)
);
