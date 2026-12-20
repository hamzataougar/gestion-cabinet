import type { NextConfig } from 'next'

const config: NextConfig = {
  // Servi derrière nginx sur *.tabibpro.localhost (un sous-domaine par médecin).
  allowedDevOrigins: ['*.tabibpro.localhost'],
  poweredByHeader: false,
  agentRules: false,
  experimental: { agentUpgrade: false },
}

export default config
