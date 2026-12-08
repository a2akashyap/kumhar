import {
  ArrowRight, ArrowUp, Bell, Briefcase, Calendar, CalendarDays, CalendarPlus, Check, ChevronLeft, ChevronRight,
  CircleCheck, CircleX, Clock, Eye, Facebook, HeartHandshake, Info, Instagram, Lock, LogIn, Mail, MapPin, Menu,
  MessageCircle, Navigation, Phone, Plus, Search, Send, Target, UserRound, Users, X, Youtube,
} from 'lucide-react';

// Same Lucide icon set (and version) the original site loaded from the CDN, addressed by its kebab-case names.
const ICONS = {
  'arrow-right': ArrowRight, 'arrow-up': ArrowUp, bell: Bell, briefcase: Briefcase, calendar: Calendar,
  'calendar-days': CalendarDays, 'calendar-plus': CalendarPlus, check: Check, 'chevron-left': ChevronLeft,
  'chevron-right': ChevronRight, 'circle-check': CircleCheck, 'circle-x': CircleX, clock: Clock, eye: Eye,
  facebook: Facebook, 'heart-handshake': HeartHandshake, info: Info, instagram: Instagram, lock: Lock,
  'log-in': LogIn, mail: Mail, 'map-pin': MapPin, menu: Menu, 'message-circle': MessageCircle,
  navigation: Navigation, phone: Phone, plus: Plus, search: Search, send: Send, target: Target,
  'user-round': UserRound, users: Users, x: X, youtube: Youtube,
};

export default function Icon({ name }) {
  const Component = ICONS[name];
  return Component ? <Component /> : null;
}
