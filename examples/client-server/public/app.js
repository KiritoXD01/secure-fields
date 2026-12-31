import {
  attachFormEncryption,
  fetchPublicKeyMetadata,
} from '@secure-fields/javascript';

const PURPOSE = 'demo.account';
const FIXTURE_NOTE = 'demo-note';
const FIXTURE_ACCOUNT = 'fake-account-0001';

const form = document.querySelector('#demo-form');
const submitButton = document.querySelector('#submit-button');
const statusEl = document.querySelector('#status');
const metadataEl = document.querySelector('#public-key');
const sentEl = document.querySelector('#browser-sent');
const recoveredEl = document.querySelector('#server-recovered');

function currentLang() {
  return document.documentElement.lang === 'en' ? 'en' : 'es';
}

function t(es, en) {
  return currentLang() === 'en' ? en : es;
}

function setStatus(message, isError) {
  if (!(statusEl instanceof HTMLElement)) {
    return;
  }
  statusEl.textContent = message;
  statusEl.classList.toggle('error', Boolean(isError));
}

function showJson(element, value) {
  if (element instanceof HTMLElement) {
    element.textContent = JSON.stringify(value, null, 2);
  }
}

async function start() {
  if (!(form instanceof HTMLFormElement) || !(submitButton instanceof HTMLButtonElement)) {
    return;
  }

  const note = form.querySelector('#note');
  const accountEntry = form.querySelector('#account_number');
  if (note instanceof HTMLInputElement && note.value === '') {
    note.value = FIXTURE_NOTE;
  }
  if (accountEntry instanceof HTMLInputElement && accountEntry.value === '') {
    accountEntry.value = FIXTURE_ACCOUNT;
  }

  let metadata;
  try {
    metadata = await fetchPublicKeyMetadata('/secure-fields/public-key');
  } catch {
    setStatus(
      t(
        'No se pudo cargar la clave pública. Arranca el servidor local del ejemplo.',
        'Could not load the public key. Start the local example server.',
      ),
      true,
    );
    submitButton.disabled = true;
    return;
  }

  showJson(metadataEl, {
    version: metadata.version,
    algorithm: metadata.algorithm,
    key_id: metadata.keyId,
    public_key: metadata.publicKeyBase64,
  });

  let pendingSubmit = false;
  let encryptedSubmit = false;

  attachFormEncryption(form, {
    purpose: PURPOSE,
    metadata,
    representation: 'json',
    onEncryptedJson: async (body) => {
      encryptedSubmit = true;
      pendingSubmit = false;
      showJson(sentEl, body);
      setStatus(
        t(
          'El navegador envió solo ciphertext en el campo protegido. Esperando al servidor…',
          'The browser sent ciphertext only for the protected field. Waiting for the server…',
        ),
        false,
      );

      try {
        const response = await fetch('/submit', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body),
        });
        const payload = await response.json();
        showJson(recoveredEl, payload);
        if (!response.ok) {
          setStatus(
            t(
              'El servidor rechazó el payload. No hubo fallback a texto plano.',
              'The server rejected the payload. There was no plaintext fallback.',
            ),
            true,
          );
          return;
        }
        setStatus(
          t(
            'El servidor descifró el campo protegido con la clave privada local.',
            'The server decrypted the protected field with the local private key.',
          ),
          false,
        );
      } catch {
        setStatus(
          t('La solicitud al servidor falló.', 'The request to the server failed.'),
          true,
        );
      } finally {
        submitButton.disabled = false;
      }
    },
  });

  submitButton.disabled = false;

  form.addEventListener('submit', () => {
    pendingSubmit = true;
    encryptedSubmit = false;
    submitButton.disabled = true;
    setStatus(t('Cifrando el campo protegido…', 'Encrypting the protected field…'), false);
    window.setTimeout(() => {
      if (pendingSubmit && !encryptedSubmit) {
        pendingSubmit = false;
        submitButton.disabled = false;
        setStatus(
          t(
            'El cifrado falló. El formulario no se envió y no hubo fallback a texto plano.',
            'Encryption failed. The form was not submitted and there was no plaintext fallback.',
          ),
          true,
        );
      }
    }, 1500);
  });
}

void start();
