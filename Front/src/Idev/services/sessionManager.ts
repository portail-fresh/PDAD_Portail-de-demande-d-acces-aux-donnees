let setSessionExpiredExternal: ((value: boolean) => void) | null = null;

export const registerSetSessionExpired = (fn: (value: boolean) => void) => {
  setSessionExpiredExternal = fn;
};

export const notifySessionExpired = () => {
  if (setSessionExpiredExternal) {
    setSessionExpiredExternal(true);
  }
};
