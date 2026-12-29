import type { RouteObject } from 'react-router'
import { ModulePage } from '@/features/system/WorkspacePages'

const routes: RouteObject[] = [
  { path: 'projects', element: <ModulePage section="projects" /> },
]
export default routes
