"use client";

import { createContext, useContext, type ReactNode } from "react";
import type { ClientConfig } from "./config";

const ConfigContext = createContext<ClientConfig | null>(null);

export function StoreConfigProvider({ value, children }: { value: ClientConfig; children: ReactNode }) {
  return <ConfigContext.Provider value={value}>{children}</ConfigContext.Provider>;
}

/** The store configuration in client components (provided by the root layout). */
export function useStoreConfig(): ClientConfig {
  const value = useContext(ConfigContext);
  if (!value) throw new Error("useStoreConfig needs <StoreConfigProvider> (root layout).");
  return value;
}
