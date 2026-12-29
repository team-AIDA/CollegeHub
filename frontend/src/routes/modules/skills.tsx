import type { RouteObject } from 'react-router'
import { ModulePage } from '@/features/system/WorkspacePages'

const routes: RouteObject[] = [
  { path: 'skills', element: <ModulePage section="skills" /> },
]
export default routes
