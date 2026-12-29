import type { RouteObject } from 'react-router'
import { ModulePage } from '@/features/system/WorkspacePages'

const routes: RouteObject[] = [
  { path: 'matching', element: <ModulePage section="matching" /> },
]
export default routes
