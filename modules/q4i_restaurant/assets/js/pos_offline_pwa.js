/**
 * Q4I Restaurant Offline-First Browser PWA Engine (IndexedDB Queue + Auto-Sync)
 * Queues POS tickets locally when Wi-Fi / 4G drops and replays them idempotently
 * using `client_order_uuid` once connectivity restores.
 */
(function (window) {
    'use strict';

    const DB_NAME    = 'Q4iRestOfflineDB';
    const STORE_NAME = 'pending_orders';
    const DB_VERSION = 1;

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!window.indexedDB) {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = window.indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = function (e) {
                const db = e.target.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'client_order_uuid' });
                }
            };
            req.onsuccess = (e) => resolve(e.target.result);
            req.onerror   = (e) => reject(e.target.error);
        });
    }

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'q4i-' + Date.now() + '-' + Math.random().toString(16).slice(2, 10);
    }

    async function enqueueOrder(payload) {
        const record = Object.assign({}, payload, {
            client_order_uuid: payload.client_order_uuid || generateUuid(),
            queued_at: new Date().toISOString(),
        });
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).put(record);
            tx.oncomplete = () => resolve(record);
            tx.onerror    = (e) => reject(e.target.error);
        });
    }

    async function getPendingOrders() {
        try {
            const db = await openDb();
            return await new Promise((resolve, reject) => {
                const tx  = db.transaction(STORE_NAME, 'readonly');
                const req = tx.objectStore(STORE_NAME).getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror   = () => resolve([]);
            });
        } catch (err) {
            return [];
        }
    }

    async function removeOrder(uuid) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).delete(uuid);
            tx.oncomplete = () => resolve(true);
            tx.onerror    = (e) => reject(e.target.error);
        });
    }

    async function updateStatusBadge() {
        const badge = document.getElementById('q4i-pwa-status-badge');
        const cntEl = document.getElementById('q4i-pwa-queue-count');
        const pending = await getPendingOrders();
        if (cntEl) {
            cntEl.textContent = pending.length;
        }
        if (badge) {
            if (navigator.onLine) {
                badge.className = pending.length > 0 ? 'label label-warning' : 'label label-success';
                badge.textContent = pending.length > 0 ? 'SYNCING (' + pending.length + ')' : 'POS ONLINE (PWA)';
            } else {
                badge.className = 'label label-danger';
                badge.textContent = 'OFFLINE QUEUE (' + pending.length + ')';
            }
        }
    }

    let syncing = false;
    async function syncPendingOrders(endpointUrl, notifyFn) {
        if (syncing || !navigator.onLine) {
            await updateStatusBadge();
            return { synced: 0 };
        }
        const pending = await getPendingOrders();
        if (!pending.length) {
            await updateStatusBadge();
            return { synced: 0 };
        }
        syncing = true;
        let syncedCount = 0;
        try {
            for (const orderPayload of pending) {
                const body = new URLSearchParams();
                Object.keys(orderPayload).forEach((k) => body.append(k, orderPayload[k]));
                if (typeof csrfData !== 'undefined' && csrfData.token_name && csrfData.hash) {
                    body.append(csrfData.token_name, csrfData.hash);
                }
                const resp = await fetch(endpointUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest' },
                    body: body.toString(),
                    credentials: 'same-origin',
                });
                if (resp.ok) {
                    const data = await resp.json();
                    if (data && data.ok) {
                        await removeOrder(orderPayload.client_order_uuid);
                        syncedCount++;
                    }
                }
            }
        } catch (err) {
            // Leave remaining tickets safely inside IndexedDB for next retry
        } finally {
            syncing = false;
            await updateStatusBadge();
        }
        if (syncedCount > 0 && typeof notifyFn === 'function') {
            notifyFn(syncedCount);
        }
        return { synced: syncedCount };
    }

    window.Q4iOfflinePOS = {
        generateUuid,
        enqueueOrder,
        getPendingOrders,
        syncPendingOrders,
        updateStatusBadge,
    };

    window.addEventListener('online', () => {
        updateStatusBadge();
        if (typeof window.admin_url !== 'undefined') {
            syncPendingOrders(window.admin_url + 'q4i_restaurant/create_order', (n) => {
                if (typeof alert_float === 'function') {
                    alert_float('success', n + ' offline POS order(s) synced automatically.');
                }
            });
        }
    });
    window.addEventListener('offline', updateStatusBadge);
    document.addEventListener('DOMContentLoaded', updateStatusBadge);
})(window);
