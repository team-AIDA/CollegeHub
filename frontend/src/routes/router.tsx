import { createBrowserRouter, Navigate } from 'react-router'
import { AppShell } from '@/layouts/AppShell'
import { SessionGate } from '@/features/auth/SessionGate'
import { LoginPage } from '@/features/auth/LoginPage'
import { CollegePicker } from '@/features/colleges/CollegePicker'
import { Overview } from '@/features/system/WorkspacePages'
import { DashboardLayout } from '@/layouts/DashboardLayout'
import { HealthPage } from '@/features/system/HealthPage'
import skills from './modules/skills'
import projects from './modules/projects'
import matching from './modules/matching'
import portfolio from './modules/portfolio'

export const router = createBrowserRouter([{
  path: '/',
  Component: AppShell,
  children: [
    { path: 'health', Component: HealthPage },
    {
      Component: SessionGate,
      children: [
        { path: 'login', Component: LoginPage },
        { index: true, Component: CollegePicker },
        {
          path: 'colleges/:collegeId',
          Component: DashboardLayout,
          children: [
            { index: true, Component: Overview },
            ...skills, ...projects, ...matching, ...portfolio,
          ],
        },
      ],
    },
    { path: '*', element: <Navigate to="/" replace /> },
  ],
}])
