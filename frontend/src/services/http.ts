import axios from 'axios'

export const http = axios.create({
  baseURL: '/api',
  timeout: 8000,
  headers: { Accept: 'application/json' },
  withCredentials: true,
  withXSRFToken: true,
})
