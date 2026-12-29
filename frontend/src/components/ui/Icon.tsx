const paths = {
  moon: 'M20.7 14.3A9 9 0 0 1 9.7 3.2a9 9 0 1 0 11 11.1Z',
  sun: 'M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5M17 12a5 5 0 1 1-10 0 5 5 0 0 1 10 0',
  mail: 'M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2Zm-1 2 9 6 9-6',
  lock: 'M6 10h12q2 0 2 2v7q0 2-2 2H6q-2 0-2-2v-7q0-2 2-2Zm1 0V7a5 5 0 0 1 10 0v3m-5 4v3',
  eye: 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12ZM15 12a3 3 0 1 0-6 0 3 3 0 0 0 6 0',
  hidden: 'm3 3 18 18M9 5.5Q10 5 12 5c6.5 0 10 7 10 7s-.7 1.5-2.5 3.3M5.2 7.2A17 17 0 0 0 2 12s3.5 7 10 7q3 0 5-1.2M10 10a3 3 0 0 0 4 4',
  right: 'M4 12h16m-7-7 7 7-7 7',
  left: 'M20 12H4m7-7-7 7 7 7',
  health: 'M2 12h5l3-9 4 18 3-9h5',
  college: 'm2 8 10-5 10 5H2Zm3 3v6m4.7-6v6m4.6-6v6m4.7-6v6M2 20h20',
  logout: 'M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m5-13 5 5-5 5M9 12h11',
  skills: 'M4 20v-6h4v6H4Zm6 0V9h4v11h-4Zm6 0V4h4v16h-4Z',
  projects: 'M2 7q0-2 2-2h5l2 3h9q2 0 2 2v8q0 2-2 2H4q-2 0-2-2V7Zm0 4h20',
  matching: 'M3 20v-1a6 6 0 0 1 12 0v1M13 7a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm4-3a4 4 0 0 1 0 7m1 3q4 1 4 6',
  portfolio: 'M6 3h12q2 0 2 2v14q0 2-2 2H6q-2 0-2-2V5q0-2 2-2ZM9 17h6m0-8a3 3 0 1 0-6 0 3 3 0 0 0 6 0Z',
  switch: 'M3 8h17l-4-4M21 16H4l4 4',
}

export function Icon({ name }: { name: keyof typeof paths }) {
  return <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
    <path d={paths[name]} />
  </svg>
}
