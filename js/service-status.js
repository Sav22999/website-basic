/**
 * Asks the server how its services are.
 * Resolves with {state: "ok" | "warn" | "bad" | "offline", signin, sync, email, details, ms}.
 */
function checkService() {
    const start = performance.now();
    return fetch("/api/v2/status/", {headers: {"Accept": "application/json"}, cache: "no-store"})
        .then((response) => response.json().catch(() => null).then((body) => {
            const data = body && body.data || {};
            const reachable = response.ok && body !== null && body.status === "Successful" && data.reachable === true;
            const database = reachable && data.database === true;
            const sync = database && data.schema === true;
            const email = reachable && data.mailer === true;
            return {
                state: sync && email ? "ok" : (database ? "warn" : "bad"),
                signin: database,
                sync: sync,
                email: email,
                details: data,
                http: response.status,
                ms: Math.round(performance.now() - start)
            };
        }))
        .catch(() => ({state: "offline", signin: false, sync: false, email: false, details: {}, http: null, ms: null}));
}
