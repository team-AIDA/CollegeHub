import type { RouteObject } from 'react-router'
import { ModulePage } from '@/features/system/WorkspacePages'

const routes: RouteObject[] = [
  { path: 'portfolio', element: <ModulePage section="portfolio" /> },
]
export default routes
