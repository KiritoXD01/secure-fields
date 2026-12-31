import sodium from 'libsodium-wrappers';

let readyPromise: Promise<typeof sodium> | null = null;

export async function getSodium(): Promise<typeof sodium> {
  if (readyPromise === null) {
    readyPromise = sodium.ready.then(() => sodium);
  }
  return readyPromise;
}
