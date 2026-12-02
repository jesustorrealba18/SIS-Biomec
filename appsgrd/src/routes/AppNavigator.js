import React from 'react';
import { NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createDrawerNavigator } from '@react-navigation/drawer';
import { useSelector } from 'react-redux';
import { selectAutenticado } from '../store/slices/authSlice';

import HomePage from '../views/HomePage';
import AtletasPage from '../views/AtletasPage';
import AtletaFormPage from '../views/AtletaFormPage';
import ObservacionesPage from '../views/ObservacionesPage';
import ObservacionFormPage from '../views/ObservacionFormPage';
import SesionesPage from '../views/SesionesPage';
import SesionFormPage from '../views/SesionFormPage';
import SesionCompletarPage from '../views/SesionCompletarPage';
import DrawerContent from '../components/DrawerContent';
import MarcasPage from '../views/MarcasPage';
import MarcaFormPage from '../views/MarcaFormPage';
import AsistenciaPage from '../views/AsistenciaPage';

import LoginPage from '../views/LoginPage';
import RegisterPage from '../views/RegisterPage';
import PerfilPage from '../views/PerfilPage';
import PerfilEditPage from '../views/PerfilEditPage';
import CronometroLivePage from '../views/CronometroLivePage';

const Stack = createNativeStackNavigator();
const Drawer = createDrawerNavigator();

function DrawerRoutes() {
  return (
    <Drawer.Navigator
      drawerContent={(props) => <DrawerContent {...props} />}
      screenOptions={{
        headerShown: false,
        drawerType: 'front',
        drawerStyle: { width: 300 },
      }}
    >
      <Drawer.Screen name="Inicio" component={HomePage} />
      <Drawer.Screen name="Atletas" component={AtletasPage} />
      <Drawer.Screen name="Sesiones" component={SesionesPage} />
      <Drawer.Screen name="Observaciones" component={ObservacionesPage} />
      <Drawer.Screen name="Marcas" component={MarcasPage} />
      <Drawer.Screen name="Asistencia" component={AsistenciaPage} />
      <Drawer.Screen name="Perfil" component={PerfilPage} />
    </Drawer.Navigator>
  );
}

export default function AppNavigator() {
  const autenticado = useSelector(selectAutenticado);

  return (
    <NavigationContainer>
      <Stack.Navigator screenOptions={{ headerShown: false }}>
        {!autenticado ? (
          <>
            <Stack.Screen name="Login" component={LoginPage} />
            <Stack.Screen name="Register" component={RegisterPage} />
          </>
        ) : (
          <>
            <Stack.Screen name="Principal" component={DrawerRoutes} />
            <Stack.Screen name="AtletaForm" component={AtletaFormPage} />
            <Stack.Screen name="SesionForm" component={SesionFormPage} />
            <Stack.Screen name="SesionCompletar" component={SesionCompletarPage} />
            <Stack.Screen name="ObservacionForm" component={ObservacionFormPage} />
            <Stack.Screen name="MarcaForm" component={MarcaFormPage} />
            <Stack.Screen name="CronometroLive" component={CronometroLivePage} />
            <Stack.Screen name="PerfilEdit" component={PerfilEditPage} />
          </>
        )}
      </Stack.Navigator>
    </NavigationContainer>
  );
}