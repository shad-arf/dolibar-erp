# Isolated Dolibarr test deployment

Clone this repository on the test server at `/opt/haval-dolibar-erp-test`.
Copy the checkout to `/opt/haval-dolibar-erp-test-runtime` before starting the app.
The Dolibarr image modifies SQL installation files during first startup, so its
bind mount uses the runtime copy rather than the Git checkout.

Create `deploy/test-server/.env` from `.env.example` with unique random secrets.
The Compose file binds the app to `127.0.0.1:8091`, ready for an Nginx virtual
host. It provisions a separate MariaDB database and documents volume. Run it
from this directory with:

```bash
docker compose --env-file .env up -d
```

The first startup installs an empty Dolibarr 23.0.3 database and creates the
`admin` user using `DOLI_ADMIN_PASSWORD`. It does not import data from any
existing Dolibarr instance.
